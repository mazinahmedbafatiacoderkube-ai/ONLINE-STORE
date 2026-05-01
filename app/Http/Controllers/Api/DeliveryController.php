<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function getDeliveryOrders(Request $request): JsonResponse
    {
        $shipments = Shipment::with('order.customer')
            ->where('delivery_agent_id', $request->user()->id)
            ->whereIn('status', ['assigned', 'shipped', 'out_for_delivery'])
            ->get();

        return response()->json($shipments);
    }

    public function updateStatus(Request $request, int $shipmentId): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:out_for_delivery,delivered,failed'],
        ]);

        $shipment = Shipment::where('id', $shipmentId)
            ->where('delivery_agent_id', $request->user()->id)
            ->firstOrFail();

        try {
            $shipment->updateShipmentStatus($validated['status'], $request->user()->id);

            if ($validated['status'] === 'delivered') {
                $shipment->order->updateStatus('delivered');
            } elseif ($validated['status'] === 'out_for_delivery') {
                $shipment->order->updateStatus('out_for_delivery');
            } elseif ($validated['status'] === 'failed') {
                $shipment->order->updateStatus('failed');
            }
        } catch (\Throwable $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json($shipment->fresh(['order', 'logs']));
    }
}
