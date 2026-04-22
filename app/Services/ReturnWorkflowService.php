<?php

namespace App\Services;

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
            ['reason' => $reason, 'status' => 'pending']
        );
    }

    public function assignAgent(ReturnRequest $return, User $agent, int $actorId): ReturnRequest
    {
        if (! $return->canBeAssigned()) {
            throw new \RuntimeException('Only pending return requests can be assigned.');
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

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'handler']);
    }

    public function reject(ReturnRequest $return, int $actorId): ReturnRequest
    {
        $return->update([
            'status' => 'rejected',
            'handled_by' => $actorId,
            'assigned_delivery_agent_id' => null,
        ]);

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'handler']);
    }

    public function markPickedUp(ReturnRequest $return, int $actorId): ReturnRequest
    {
        if ($return->status !== 'pickup_assigned') {
            throw new \RuntimeException('Only assigned return pickups can be marked as picked up.');
        }

        $return->update([
            'status' => 'picked_up',
            'handled_by' => $actorId,
            'picked_up_at' => now(),
        ]);

        return $return->fresh(['order.customer', 'assignedDeliveryAgent', 'handler']);
    }

    public function markDeliveredToWarehouse(ReturnRequest $return, int $actorId): ReturnRequest
    {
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

            if ($return->order->payment && $return->order->payment->status === 'paid') {
                $return->order->payment->update(['status' => 'refunded']);
                $return->order->update(['payment_status' => 'refunded']);
            }

            $return->order->updateStatus('returned');

            $return->update([
                'status' => 'delivered_to_warehouse',
                'handled_by' => $actorId,
                'delivered_to_warehouse_at' => now(),
                'refunded_at' => $return->order->payment_status === 'refunded' ? now() : null,
            ]);
        });

        return $return->fresh(['order.customer', 'order.payment', 'assignedDeliveryAgent', 'handler']);
    }
}
