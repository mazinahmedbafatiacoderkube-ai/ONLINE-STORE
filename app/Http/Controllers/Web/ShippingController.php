<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ReturnWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingController extends Controller
{
    public function dashboard(): View
    {
        return view('roles.shipping.dashboard', [
            'packedCount' => Order::where('status', 'packed')->count(),
            'shipmentCount' => Shipment::count(),
            'returnCount' => ReturnRequest::whereNotIn('status', ['rejected', 'delivered_to_warehouse'])->count(),
        ]);
    }

    public function packedOrders(): View
    {
        return view('roles.shipping.orders.index', [
            'title' => 'Packed Orders',
            'orders' => Order::with(['customer', 'shipment'])->where('status', 'packed')->latest()->get(),
        ]);
    }

    public function shippedOrders(): View
    {
        return view('roles.shipping.orders.index', [
            'title' => 'Shipped Orders',
            'orders' => Order::with(['customer', 'shipment'])->where('status', 'shipped')->latest()->get(),
        ]);
    }

    public function markAsShipped(int $orderId, NotificationService $notificationService): RedirectResponse
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'packed') {
            return back()->withErrors(['order' => 'Only packed orders can be marked as shipped.']);
        }

        $order->updateStatus('shipped');
        $order->shipment?->updateShipmentStatus('shipped', auth()->id());
        $notificationService->notifyOrderShipped($order, auth()->id());

        return back()->with('status', 'Order marked as shipped.');
    }

    public function shipments(): View
    {
        return view('roles.shipping.shipments.index', [
            'shipments' => Shipment::with(['order.customer', 'deliveryAgent'])->latest()->get(),
        ]);
    }

    public function shipmentDetails(int $id): View
    {
        $shipment = Shipment::with(['order.customer', 'deliveryAgent', 'logs.updater'])->findOrFail($id);

        return view('roles.shipping.shipments.show', [
            'shipment' => $shipment,
            'agents' => User::where('role', 'delivery_agent')
                ->where(function ($query) use ($shipment) {
                    $query->whereDoesntHave('shipmentsAsAgent', function ($shipmentQuery) use ($shipment) {
                        $shipmentQuery
                            ->whereIn('status', ['assigned', 'out_for_delivery'])
                            ->where('id', '!=', $shipment->id);
                    });

                    if ($shipment->delivery_agent_id) {
                        $query->orWhere('id', $shipment->delivery_agent_id);
                    }
                })
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function assignAgent(Request $request, int $shipmentId, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_agent_id' => ['required', 'exists:users,id'],
        ]);

        $shipment = Shipment::findOrFail($shipmentId);
        $agent = User::where('role', 'delivery_agent')->findOrFail($validated['delivery_agent_id']);

        $isBusy = $agent->shipmentsAsAgent()
            ->whereIn('status', ['assigned', 'out_for_delivery'])
            ->where('id', '!=', $shipment->id)
            ->exists();

        $hasActiveReturn = $agent->assignedReturns()
            ->whereIn('status', ['pickup_assigned', 'picked_up'])
            ->exists();

        if ($isBusy || $hasActiveReturn) {
            return back()->withErrors(['delivery_agent_id' => 'That delivery agent is already assigned to another active delivery.']);
        }

        $shipment->update([
            'delivery_agent_id' => $agent->id,
            'shipping_manager_id' => auth()->id(),
        ]);
        $shipment->updateShipmentStatus('assigned', auth()->id());
        $notificationService->notifyDeliveryAssigned($shipment->order, $shipment, $agent, auth()->id());

        return back()->with('status', 'Delivery agent assigned.');
    }

    public function deliveryAgents(): View
    {
        return view('roles.shipping.delivery-agents', [
            'agents' => User::where('role', 'delivery_agent')->get(),
        ]);
    }

    public function returns(): View
    {
        return view('roles.shipping.returns.index', [
            'returns' => ReturnRequest::with(['order.customer', 'handler', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor'])->latest()->get(),
        ]);
    }

    public function returnDetails(int $id): View
    {
        return view('roles.shipping.returns.show', [
            'return' => ReturnRequest::with(['order.customer', 'order.items.product', 'order.payment', 'handler', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor'])->findOrFail($id),
        ]);
    }

    public function approveReturn(int $id): RedirectResponse
    {
        ReturnRequest::findOrFail($id);

        return back()->withErrors(['return' => 'Assign the pickup agent from warehouse returns to continue this request.']);
    }

    public function rejectReturn(int $id, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $return = ReturnRequest::findOrFail($id);

        try {
            $return = $returnWorkflowService->reject($return, auth()->id());
        } catch (\Throwable $exception) {
            return back()->withErrors(['return' => $exception->getMessage()]);
        }

        $notificationService->notifyReturnRejected($return, auth()->id());

        return back()->with('status', 'Return rejected.');
    }

    public function completeReturn(int $id): RedirectResponse
    {
        ReturnRequest::findOrFail($id);

        return back()->withErrors(['return' => 'Returns are completed automatically once the delivery agent brings them back to the warehouse.']);
    }
}
