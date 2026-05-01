<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Services\NotificationService;
use App\Services\ReturnWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function dashboard(): View
    {
        return view('roles.delivery.dashboard', [
            'assignedCount' => Shipment::where('delivery_agent_id', auth()->id())->where('status', 'assigned')->count(),
            'progressCount' => Shipment::where('delivery_agent_id', auth()->id())->where('status', 'out_for_delivery')->count(),
            'completedCount' => Shipment::where('delivery_agent_id', auth()->id())->where('status', 'delivered')->count(),
            'returnCount' => ReturnRequest::where('assigned_delivery_agent_id', auth()->id())->whereIn('status', ['pickup_assigned', 'picked_up'])->count(),
        ]);
    }

    public function assignedDeliveries(): View
    {
        return view('roles.delivery.shipments.index', [
            'title' => 'Assigned Deliveries',
            'shipments' => Shipment::with('order.customer')->where('delivery_agent_id', auth()->id())->where('status', 'assigned')->latest()->get(),
        ]);
    }

    public function inProgressDeliveries(): View
    {
        return view('roles.delivery.shipments.index', [
            'title' => 'In Progress Deliveries',
            'shipments' => Shipment::with('order.customer')->where('delivery_agent_id', auth()->id())->where('status', 'out_for_delivery')->latest()->get(),
        ]);
    }

    public function completedDeliveries(): View
    {
        return view('roles.delivery.shipments.index', [
            'title' => 'Completed Deliveries',
            'shipments' => Shipment::with('order.customer')->where('delivery_agent_id', auth()->id())->where('status', 'delivered')->latest()->get(),
        ]);
    }

    public function shipmentDetails(int $id): View
    {
        return view('roles.delivery.shipments.show', [
            'shipment' => Shipment::with(['order.customer', 'order.items.product', 'logs.updater', 'deliveryAgent'])
                ->where('delivery_agent_id', auth()->id())
                ->findOrFail($id),
        ]);
    }

    public function markOutForDelivery(int $shipmentId, NotificationService $notificationService): RedirectResponse
    {
        $shipment = Shipment::where('delivery_agent_id', auth()->id())->findOrFail($shipmentId);

        if ($shipment->status !== 'assigned') {
            return back()->withErrors(['shipment' => 'Only assigned deliveries can be moved out for delivery.']);
        }

        $shipment->updateShipmentStatus('out_for_delivery', auth()->id());
        $shipment->order->updateStatus('out_for_delivery');
        $notificationService->notifyOutForDelivery($shipment->order, auth()->id());

        return back()->with('status', 'Shipment marked out for delivery.');
    }

    public function markDelivered(int $shipmentId, NotificationService $notificationService): RedirectResponse
    {
        $shipment = Shipment::where('delivery_agent_id', auth()->id())->findOrFail($shipmentId);

        if ($shipment->status !== 'out_for_delivery') {
            return back()->withErrors(['shipment' => 'Move the shipment out for delivery before marking it delivered.']);
        }

        $shipment->updateShipmentStatus('delivered', auth()->id());
        $shipment->order->updateStatus('delivered');
        $notificationService->notifyDelivered($shipment->order, auth()->id());

        return back()->with('status', 'Shipment marked delivered.');
    }

    public function markFailed(int $shipmentId, NotificationService $notificationService): RedirectResponse
    {
        $shipment = Shipment::where('delivery_agent_id', auth()->id())->findOrFail($shipmentId);

        if (! in_array($shipment->status, ['assigned', 'out_for_delivery'], true)) {
            return back()->withErrors(['shipment' => 'This delivery can no longer be marked as failed.']);
        }

        $shipment->updateShipmentStatus('failed', auth()->id());
        $shipment->order->updateStatus('failed');
        $notificationService->notifyDeliveryFailed($shipment->order, auth()->id());

        return back()->with('status', 'Delivery marked failed.');
    }

    public function getCustomerDetails(int $id): View
    {
        return view('roles.delivery.customer-details', [
            'shipment' => Shipment::with('order.customer')->where('delivery_agent_id', auth()->id())->findOrFail($id),
        ]);
    }

    public function returns(): View
    {
        return view('roles.delivery.returns.index', [
            'returns' => ReturnRequest::with(['order.customer', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor'])
                ->where('assigned_delivery_agent_id', auth()->id())
                ->latest()
                ->get(),
        ]);
    }

    public function returnDetails(int $id): View
    {
        return view('roles.delivery.returns.show', [
            'return' => ReturnRequest::with(['order.customer', 'order.items.product', 'order.payment', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor'])
                ->where('assigned_delivery_agent_id', auth()->id())
                ->findOrFail($id),
        ]);
    }

    public function markReturnPickedUp(int $id, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $return = ReturnRequest::where('assigned_delivery_agent_id', auth()->id())->findOrFail($id);

        try {
            $return = $returnWorkflowService->markPickedUp($return, auth()->id());
        } catch (\Throwable $exception) {
            return back()->withErrors(['return' => $exception->getMessage()]);
        }

        $notificationService->notifyReturnPickedUp($return, auth()->id());

        return back()->with('status', 'Return marked as picked up.');
    }

    public function markReturnDeliveredToWarehouse(int $id, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $return = ReturnRequest::where('assigned_delivery_agent_id', auth()->id())->findOrFail($id);

        try {
            $return = $returnWorkflowService->markDeliveredToWarehouse($return, auth()->id());
        } catch (\Throwable $exception) {
            return back()->withErrors(['return' => $exception->getMessage()]);
        }

        $notificationService->notifyReturnDeliveredToWarehouse($return, auth()->id());

        return back()->with('status', 'Return delivered to the warehouse.');
    }

    public function completeRefund(int $id, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $return = ReturnRequest::where('assigned_delivery_agent_id', auth()->id())->findOrFail($id);

        try {
            $return = $returnWorkflowService->completeRefund($return, auth()->id());
        } catch (\Throwable $exception) {
            return back()->withErrors(['return' => $exception->getMessage()]);
        }

        $notificationService->notifyReturnCompleted($return, auth()->id());

        return back()->with('status', 'Refund marked as completed.');
    }
}
