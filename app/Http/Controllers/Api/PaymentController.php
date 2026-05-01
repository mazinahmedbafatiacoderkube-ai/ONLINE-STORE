<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index(Request $request, int $orderId): JsonResponse
    {
        $payment = Payment::where('order_id', $orderId)->firstOrFail();
        $order = $payment->order;
        $user = $request->user();

        if ($user->role === 'user' && $order->customer_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($payment);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['error' => 'Only the owner/admin can manage payment state.'], 403);
        }

        $validated = $request->validate([
            'order_id' => ['required', 'exists:oms_orders,id'],
            'payment_method' => ['required', 'in:cod,card,upi'],
        ]);

        $order = Order::findOrFail($validated['order_id']);

        $payment = Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'amount' => $order->total_amount,
                'payment_method' => $validated['payment_method'],
                'status' => $validated['payment_method'] === 'cod' ? 'pending' : 'paid',
                'transaction_id' => 'TXN'.Str::upper(Str::random(12)),
            ]
        );

        if ($validated['payment_method'] !== 'cod') {
            $order->update(['payment_status' => 'paid']);
        }

        return response()->json($payment, 201);
    }
}
