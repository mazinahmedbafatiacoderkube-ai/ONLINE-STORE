<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\ReturnWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = ReturnRequest::with(['order.items.product', 'order.customer', 'order.payment', 'handler', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'chat.messages.sender'])
            ->latest();

        if ($user->role === 'user') {
            $query->whereHas('order', fn ($orderQuery) => $orderQuery->where('customer_id', $user->id));
        } elseif ($user->role === 'delivery_agent') {
            $query->where('assigned_delivery_agent_id', $user->id);
        }

        return response()->json($query->get());
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $return = ReturnRequest::with(['order.items.product', 'order.customer', 'order.payment', 'handler', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'chat.messages.sender'])->findOrFail($id);
        $user = $request->user();

        if ($user->role === 'user' && $return->order->customer_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($user->role === 'delivery_agent' && $return->assigned_delivery_agent_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($return);
    }

    public function store(Request $request, ReturnWorkflowService $returnWorkflowService): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:oms_orders,id'],
            'reason' => ['required', 'string'],
        ]);

        $order = Order::with('returnRequest')->findOrFail($validated['order_id']);
        $user = $request->user();

        if ($user->role === 'user' && $order->customer_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($order->status !== 'delivered') {
            return response()->json(['error' => 'Only delivered orders can be returned'], 422);
        }

        if ($order->returnRequest) {
            return response()->json(['error' => 'A return request already exists for this order'], 422);
        }

        $return = $returnWorkflowService->submit($order, $validated['reason']);

        return response()->json($return->fresh(['order.customer', 'handler', 'assignedDeliveryAgent']), 201);
    }

    public function assignAgent(Request $request, int $id, ReturnWorkflowService $returnWorkflowService): JsonResponse
    {
        $validated = $request->validate([
            'delivery_agent_id' => ['required', 'exists:users,id'],
        ]);

        $return = ReturnRequest::findOrFail($id);
        $agent = User::where('role', 'delivery_agent')->findOrFail($validated['delivery_agent_id']);

        try {
            $updatedReturn = $returnWorkflowService->assignAgent($return, $agent, $request->user()->id);
        } catch (\Throwable $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json($updatedReturn);
    }

    public function updateStatus(Request $request, int $id, ReturnWorkflowService $returnWorkflowService): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:rejected,picked_up,delivered_to_warehouse,refund_completed'],
        ]);

        $return = ReturnRequest::with(['order.items', 'order.payment'])->findOrFail($id);
        $user = $request->user();

        if ($validated['status'] === 'rejected' && ! in_array($user->role, ['warehouse_manager', 'shipping_manager', 'admin'], true)) {
            return response()->json(['error' => 'Only warehouse, shipping, or admin users can reject returns'], 403);
        }

        if (in_array($validated['status'], ['picked_up', 'delivered_to_warehouse', 'refund_completed'], true) && $return->assigned_delivery_agent_id !== $user->id) {
            return response()->json(['error' => 'Only the assigned delivery agent can update this return'], 403);
        }

        try {
            $updatedReturn = match ($validated['status']) {
                'rejected' => $returnWorkflowService->reject($return, $user->id),
                'picked_up' => $returnWorkflowService->markPickedUp($return, $user->id),
                'delivered_to_warehouse' => $returnWorkflowService->markDeliveredToWarehouse($return, $user->id),
                'refund_completed' => $returnWorkflowService->completeRefund($return, $user->id),
            };
        } catch (\Throwable $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json($updatedReturn);
    }
}
