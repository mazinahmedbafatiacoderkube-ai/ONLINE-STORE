<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (in_array($user->role, ['admin', 'warehouse_manager'], true)) {
            $orders = Order::with(['customer', 'items.product', 'shipment'])->latest()->get();
        } elseif ($user->role === 'shipping_manager') {
            $orders = Order::with(['customer', 'items.product', 'shipment'])
                ->whereIn('status', ['confirmed', 'packed', 'shipped'])
                ->latest()
                ->get();
        } elseif ($user->role === 'delivery_agent') {
            $orderIds = Shipment::where('delivery_agent_id', $user->id)->pluck('order_id');
            $orders = Order::with(['customer', 'items.product', 'shipment'])
                ->whereIn('id', $orderIds)
                ->latest()
                ->get();
        } else {
            $orders = Order::with(['items.product', 'shipment'])
                ->where('customer_id', $user->id)
                ->latest()
                ->get();
        }

        return response()->json($orders);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = Order::with(['customer', 'items.product', 'payment', 'shipment.logs'])->findOrFail($id);
        $user = $request->user();

        if ($user->role === 'user' && $order->customer_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($order);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'max:20'],
            'payment_method' => ['required', 'in:cod,card,upi'],
        ]);

        $cartItems = CartItem::with('product')
            ->where('user_id', $request->user()->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['error' => 'Cart is empty'], 400);
        }

        DB::beginTransaction();

        try {
            $totalAmount = 0;
            $order = Order::create([
                'customer_id' => $request->user()->id,
                'status' => 'pending',
                'total_amount' => 0,
                'shipping_address' => $validated['shipping_address'],
                'phone' => $validated['phone'],
                'payment_status' => 'pending',
            ]);

            foreach ($cartItems as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)->lockForUpdate()->firstOrFail();

                if (! $inventory->reserveStock($item->quantity)) {
                    throw new \RuntimeException("Insufficient stock for {$item->product->name}");
                }

                $lineTotal = $item->product->price * $item->quantity;
                $totalAmount += $lineTotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ]);
            }

            $order->update(['total_amount' => $totalAmount]);

            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'status' => $validated['payment_method'] === 'cod' ? 'pending' : 'paid',
                'transaction_id' => Str::upper(Str::random(16)),
            ]);

            if ($validated['payment_method'] !== 'cod') {
                $order->update(['payment_status' => 'paid']);
            }

            CartItem::where('user_id', $request->user()->id)->delete();

            DB::commit();

            return response()->json([
                'order' => $order->fresh(['items.product']),
                'payment' => $payment,
                'message' => 'Order created successfully',
            ], 201);
        } catch (\Throwable $exception) {
            DB::rollBack();

            return response()->json(['error' => $exception->getMessage()], 400);
        }
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,packed,shipped,out_for_delivery,delivered,failed'],
        ]);

        $order = Order::with(['items', 'shipment'])->findOrFail($id);
        $user = $request->user();
        $status = $validated['status'];

        if ($user->role === 'warehouse_manager' && ! in_array($status, ['confirmed', 'packed'], true)) {
            return response()->json(['error' => 'Warehouse manager can only confirm or pack orders'], 403);
        }

        if ($user->role === 'shipping_manager' && $status !== 'shipped') {
            return response()->json(['error' => 'Shipping manager can only mark orders as shipped'], 403);
        }

        try {
            $oldStatus = $order->status;
            $order->updateStatus($status);
        } catch (\Throwable $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        if ($oldStatus === 'pending' && $status === 'confirmed') {
            foreach ($order->items as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)->firstOrFail();
                $inventory->confirmStockReduction($item->quantity);
            }
        }

        if ($status === 'confirmed' && ! $order->shipment) {
            Shipment::create([
                'order_id' => $order->id,
                'status' => 'packed',
                'tracking_number' => 'TRK'.Str::upper(Str::random(10)),
            ]);
        }

        if ($status === 'packed') {
            $order->update(['packed_at' => now()]);
        }

        return response()->json($order->fresh(['items.product', 'shipment']));
    }
}
