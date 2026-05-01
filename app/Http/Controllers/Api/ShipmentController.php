<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShipmentController extends Controller
{
    public function index(int $id): JsonResponse
    {
        $shipment = Shipment::with(['order.customer', 'deliveryAgent', 'logs.updater'])->findOrFail($id);

        return response()->json($shipment);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:oms_orders,id'],
        ]);

        $order = Order::findOrFail($validated['order_id']);

        $shipment = Shipment::firstOrCreate(
            ['order_id' => $order->id],
            [
                'tracking_number' => 'TRK'.Str::upper(Str::random(10)),
                'status' => 'packed',
            ]
        );

        return response()->json($shipment, 201);
    }

    public function assignAgent(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'delivery_agent_id' => ['required', 'exists:users,id'],
        ]);

        $shipment = Shipment::findOrFail($id);
        $agent = User::where('role', 'delivery_agent')->findOrFail($validated['delivery_agent_id']);

        $isBusy = $agent->shipmentsAsAgent()
            ->whereIn('status', ['assigned', 'out_for_delivery'])
            ->where('id', '!=', $shipment->id)
            ->exists();

        $hasActiveReturn = $agent->assignedReturns()
            ->whereIn('status', ['pickup_assigned', 'picked_up'])
            ->exists();

        if ($isBusy || $hasActiveReturn) {
            return response()->json(['error' => 'That delivery agent is already assigned to another active delivery'], 422);
        }

        try {
            $shipment->update([
                'delivery_agent_id' => $agent->id,
                'shipping_manager_id' => $request->user()->id,
            ]);
            $shipment->updateShipmentStatus('assigned', $request->user()->id);
            $shipment->order->updateStatus('assigned');
        } catch (\Throwable $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json($shipment->fresh(['deliveryAgent', 'shippingManager']));
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:assigned,shipped,out_for_delivery,delivered,failed'],
        ]);

        $shipment = Shipment::findOrFail($id);

        try {
            $shipment->updateShipmentStatus($validated['status'], $request->user()->id);

            if ($validated['status'] === 'delivered') {
                $shipment->order->updateStatus('delivered');
            } elseif ($validated['status'] === 'out_for_delivery') {
                $shipment->order->updateStatus('out_for_delivery');
            } elseif ($validated['status'] === 'shipped') {
                $shipment->order->updateStatus('shipped');
            } elseif ($validated['status'] === 'failed') {
                $shipment->order->updateStatus('failed');
            }
        } catch (\Throwable $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json($shipment->fresh(['order', 'logs']));
    }
}
