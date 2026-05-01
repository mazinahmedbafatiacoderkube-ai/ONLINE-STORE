<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\NotificationService;
use App\Services\ReturnWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::with(['items.product', 'payment', 'shipment.deliveryAgent'])
            ->where('customer_id', auth()->id())
            ->latest()
            ->get();

        return view('store.orders.index', compact('orders'));
    }

    public function show(int $id): View
    {
        $order = Order::with([
            'items.product',
            'payment',
            'shipment.deliveryAgent',
            'shipment.logs.updater',
            'returnRequest.assignedDeliveryAgent',
            'returnRequest.pickupAgent',
            'returnRequest.refundProcessor',
            'returnRequest.chat.messages.sender',
        ])
            ->where('customer_id', auth()->id())
            ->findOrFail($id);

        return view('store.orders.show', compact('order'));
    }

    public function checkout(): View|RedirectResponse
    {
        $items = CartItem::with('product')->where('user_id', auth()->id())->get();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->withErrors(['cart' => 'Add an item to your cart before checkout.']);
        }

        $total = $items->sum(fn ($item) => $item->quantity * $item->product->price);

        return view('store.orders.checkout', compact('items', 'total'));
    }

    public function store(Request $request, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'max:20'],
            'payment_method' => ['required', 'in:cod,card,upi'],
        ]);

        $cartItems = CartItem::with('product')->where('user_id', auth()->id())->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        $order = DB::transaction(function () use ($cartItems, $validated) {
            $order = Order::create([
                'customer_id' => auth()->id(),
                'status' => 'pending',
                'total_amount' => 0,
                'shipping_address' => $validated['shipping_address'],
                'phone' => $validated['phone'],
                'payment_status' => 'pending',
            ]);

            $total = 0;

            foreach ($cartItems as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)->lockForUpdate()->firstOrFail();

                if (! $inventory->reserveStock($item->quantity)) {
                    abort(422, "Insufficient stock for {$item->product->name}");
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ]);

                $total += $item->quantity * $item->product->price;
            }

            $order->update(['total_amount' => $total]);

            Payment::create([
                'order_id' => $order->id,
                'amount' => $total,
                'payment_method' => $validated['payment_method'],
                'status' => $validated['payment_method'] === 'cod' ? 'pending' : 'paid',
                'transaction_id' => 'TXN'.Str::upper(Str::random(12)),
            ]);

            if ($validated['payment_method'] !== 'cod') {
                $order->update(['payment_status' => 'paid']);
            }

            CartItem::where('user_id', auth()->id())->delete();

            return $order;
        });

        $notificationService->notifyOrderPlaced($order);

        return redirect()->route('orders.index')->with('status', 'Order placed successfully.');
    }

    public function requestReturn(Request $request, int $orderId, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $order = Order::where('customer_id', auth()->id())->findOrFail($orderId);

        if ($order->status !== 'delivered') {
            return back()->withErrors(['return' => 'Only delivered orders can be returned.']);
        }

        if ($order->returnRequest) {
            return back()->withErrors(['return' => 'A return request already exists for this order.']);
        }

        $return = $returnWorkflowService->submit($order, $validated['reason']);
        $notificationService->notifyReturnSubmitted($return);

        return back()->with('status', 'Return request submitted.');
    }
}
