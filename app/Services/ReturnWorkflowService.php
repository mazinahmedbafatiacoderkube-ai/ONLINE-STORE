<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReturnWorkflowService
{
    public function submit(Order $order, string $reason): ReturnRequest
    {
        return ReturnRequest::firstOrCreate(
            ['order_id' => $order->id],
            ['reason' => $reason, 'status' => 'pending', 'refund_status' => $order->payment_status === 'paid' ? 'pending' : 'not_required', 'is_active' => true]
        );
    }

    public function assignAgent(ReturnRequest $return, User $agent, int $actorId): ReturnRequest
    {
        $this->ensureActive($return);

        if (! $return->canBeAssigned()) {
            throw new \RuntimeException('Only pending or rejected return requests can be assigned.');
        }

        $isBusy = $agent->assignedReturns()
            ->whereIn('status', ['pickup_assigned', 'picked_up'])
            ->where('id', '!=', $return->id)
            ->exists();

        if ($isBusy) {
            throw new \RuntimeException('That delivery agent is already handling another active return pickup.');
        }

        $return->update([
            'status' => 'pickup_assigned',
            'handled_by' => $actorId,
            'assigned_delivery_agent_id' => $agent->id,
            'pickup_assigned_at' => now(),
        ]);

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler', 'chat.messages.sender']);
    }

    public function reject(ReturnRequest $return, int $actorId): ReturnRequest
    {
        $this->ensureActive($return);

        if ($return->status === 'delivered_to_warehouse') {
            throw new \RuntimeException('Delivered returns cannot be rejected.');
        }

        $return->update([
            'status' => 'rejected',
            'handled_by' => $actorId,
            'assigned_delivery_agent_id' => null,
        ]);

        $this->ensureChatExists($return);

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler', 'chat.messages.sender']);
    }

    public function markPickedUp(ReturnRequest $return, int $actorId): ReturnRequest
    {
        $this->ensureActive($return);

        if ($return->status !== 'pickup_assigned') {
            throw new \RuntimeException('Only assigned return pickups can be marked as picked up.');
        }

        $return->update([
            'status' => 'picked_up',
            'handled_by' => $actorId,
            'return_pickup_agent_id' => $actorId,
            'picked_up_at' => now(),
        ]);

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler', 'chat.messages.sender']);
    }

    public function markDeliveredToWarehouse(ReturnRequest $return, int $actorId): ReturnRequest
    {
        $this->ensureActive($return);

        if ($return->status !== 'picked_up') {
            throw new \RuntimeException('Pick up the return before marking it delivered to the warehouse.');
        }

        DB::transaction(function () use ($return, $actorId): void {
            $return->loadMissing(['order.items', 'order.payment']);

            foreach ($return->order->items as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)->firstOrFail();
                $inventory->available_stock += $item->quantity;
                $inventory->save();
            }

            $return->update([
                'status' => 'delivered_to_warehouse',
                'handled_by' => $actorId,
                'delivered_to_warehouse_at' => now(),
            ]);
        });

        return $return->fresh(['order.customer', 'order.payment', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler', 'chat.messages.sender']);
    }

    public function completeRefund(ReturnRequest $return, int $actorId): ReturnRequest
    {
        $this->ensureActive($return);

        if ($return->assigned_delivery_agent_id !== $actorId) {
            throw new \RuntimeException('Only the assigned delivery agent can complete the refund.');
        }

        if (! in_array($return->status, ['pickup_assigned', 'picked_up', 'delivered_to_warehouse'], true)) {
            throw new \RuntimeException('Refund can only be completed after pickup assignment.');
        }

        if ($return->refund_status === 'completed') {
            throw new \RuntimeException('Refund is already completed.');
        }

        DB::transaction(function () use ($return, $actorId): void {
            $return->loadMissing('order.payment');

            if ($return->order->payment && $return->order->payment->status === 'paid') {
                $return->order->payment->update(['status' => 'refunded']);
                $return->order->update(['payment_status' => 'refunded']);
            }

            $return->update([
                'refund_status' => $return->order->payment?->status === 'refunded' ? 'completed' : 'not_required',
                'refund_processed_by' => $actorId,
                'refunded_at' => now(),
                'handled_by' => $actorId,
            ]);
        });

        return $return->fresh(['order.customer', 'order.payment', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler', 'chat.messages.sender']);
    }

    public function setActiveState(ReturnRequest $return, bool $isActive, int $actorId): ReturnRequest
    {
        $return->update([
            'is_active' => $isActive,
            'handled_by' => $actorId,
        ]);

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler', 'chat.messages.sender']);
    }

    public function ensureChatExists(ReturnRequest $return): Chat
    {
        return Chat::firstOrCreate([
            'return_request_id' => $return->id,
        ]);
    }

    private function ensureActive(ReturnRequest $return): void
    {
        if (! $return->is_active) {
            throw new \RuntimeException('This return request has been disabled and no further actions are allowed.');
        }
    }
}
