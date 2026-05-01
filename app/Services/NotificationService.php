<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class NotificationService
{
    public function visibleToUser(User $user): Builder
    {
        return Notification::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere(function ($roleQuery) use ($user): void {
                        $roleQuery->whereNull('user_id')
                            ->where('role_target', $user->role);
                    });
            })
            ->latest();
    }

    public function unreadCountForUser(User $user): int
    {
        return $this->visibleToUser($user)
            ->where('is_read', false)
            ->count();
    }

    public function markAsRead(Notification $notification, User $user): void
    {
        $ownedNotification = $this->visibleToUser($user)
            ->whereKey($notification->id)
            ->firstOrFail();

        if (! $ownedNotification->is_read) {
            $ownedNotification->update(['is_read' => true]);
        }
    }

    public function markAllAsRead(User $user): void
    {
        $this->visibleToUser($user)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function notifyRoles(string|array $roles, ?int $fromUserId, string $title, string $message, string $type = 'general'): void
    {
        $roleList = collect((array) $roles)
            ->filter()
            ->unique()
            ->values();

        if ($roleList->isEmpty()) {
            return;
        }

        $users = User::query()
            ->whereIn('role', $roleList->all())
            ->get(['id', 'role']);

        $this->storeForUsers($users, $fromUserId, $title, $message, $type);
    }

    public function notifyUsers(User|EloquentCollection|Collection|array $users, ?int $fromUserId, string $title, string $message, string $type = 'general'): void
    {
        $userCollection = $users instanceof User
            ? collect([$users])
            : collect($users);

        $normalizedUsers = $userCollection
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id')
            ->values();

        if ($normalizedUsers->isEmpty()) {
            return;
        }

        $this->storeForUsers($normalizedUsers, $fromUserId, $title, $message, $type);
    }

    public function notifyOrderPlaced(Order $order): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $order->customer,
            $order->customer_id,
            'Order placed',
            "Your order #{$order->id} has been placed successfully.",
            'order'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager'],
            $order->customer_id,
            'New order received',
            "Order #{$order->id} was placed by {$order->customer->name} and is waiting for review.",
            'order'
        );
    }

    public function notifyOrderConfirmed(Order $order, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Order confirmed',
            "Your order #{$order->id} has been confirmed by the warehouse team.",
            'order'
        );

        $this->notifyRoles(
            'admin',
            $actorId,
            'Order confirmed',
            "Warehouse confirmed order #{$order->id}.",
            'order'
        );
    }

    public function notifyOrderPacked(Order $order, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyRoles(
            ['admin', 'shipping_manager'],
            $actorId,
            'Order packed',
            "Order #{$order->id} is packed and ready for shipping assignment.",
            'order'
        );

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Order packed',
            "Your order #{$order->id} has been packed and is being prepared for shipment.",
            'order'
        );
    }

    public function notifyDeliveryAssigned(Order $order, Shipment $shipment, User $agent, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $agent,
            $actorId,
            'New delivery assigned',
            "Order #{$order->id} has been assigned to you for delivery.",
            'delivery'
        );

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Delivery agent assigned',
            "A delivery agent has been assigned to order #{$order->id}. Tracking number: {$shipment->tracking_number}.",
            'delivery'
        );

        $this->notifyRoles(
            ['admin', 'shipping_manager'],
            $actorId,
            'Delivery assigned',
            "Order #{$order->id} was assigned to {$agent->name}.",
            'delivery'
        );
    }

    public function notifyOrderShipped(Order $order, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Order shipped',
            "Your order #{$order->id} has been shipped.",
            'delivery'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager'],
            $actorId,
            'Order shipped',
            "Order #{$order->id} has been marked as shipped.",
            'delivery'
        );
    }

    public function notifyOutForDelivery(Order $order, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Out for delivery',
            "Your order #{$order->id} is out for delivery.",
            'delivery'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager'],
            $actorId,
            'Shipment out for delivery',
            "Order #{$order->id} is now out for delivery.",
            'delivery'
        );
    }

    public function notifyDelivered(Order $order, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Order delivered',
            "Order #{$order->id} has been delivered successfully.",
            'delivery'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager'],
            $actorId,
            'Order delivered',
            "Order #{$order->id} has been delivered.",
            'delivery'
        );
    }

    public function notifyDeliveryFailed(Order $order, int $actorId): void
    {
        $order->loadMissing('customer');

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Delivery failed',
            "Delivery for order #{$order->id} could not be completed.",
            'delivery'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager', 'shipping_manager'],
            $actorId,
            'Delivery failed',
            "Delivery for order #{$order->id} was marked as failed.",
            'delivery'
        );
    }

    public function notifyReturnSubmitted(ReturnRequest $return): void
    {
        $return->loadMissing('order.customer');
        $order = $return->order;

        $this->notifyUsers(
            $order->customer,
            $order->customer_id,
            'Return request submitted',
            "Your return request for order #{$order->id} has been submitted.",
            'return'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager', 'shipping_manager'],
            $order->customer_id,
            'New return request',
            "Order #{$order->id} has a new return request waiting for action.",
            'return'
        );
    }

    public function notifyReturnAssigned(ReturnRequest $return, User $agent, int $actorId): void
    {
        $return->loadMissing('order.customer');
        $order = $return->order;

        $this->notifyUsers(
            $agent,
            $actorId,
            'Return pickup assigned',
            "You have been assigned to pick up the return for order #{$order->id}.",
            'return'
        );

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Return pickup scheduled',
            "A delivery agent has been assigned to collect the return for order #{$order->id}.",
            'return'
        );

        $this->notifyRoles(
            ['admin', 'shipping_manager'],
            $actorId,
            'Return pickup assigned',
            "Return for order #{$order->id} was assigned to {$agent->name}.",
            'return'
        );
    }

    public function notifyReturnRejected(ReturnRequest $return, int $actorId): void
    {
        $return->loadMissing('order.customer');
        $order = $return->order;

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Return request rejected',
            "Your return request for order #{$order->id} was rejected.",
            'return'
        );

        $this->notifyRoles(
            'admin',
            $actorId,
            'Return rejected',
            "Return request for order #{$order->id} was rejected.",
            'return'
        );
    }

    public function notifyReturnPickedUp(ReturnRequest $return, int $actorId): void
    {
        $return->loadMissing('order.customer');
        $order = $return->order;

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Return picked up',
            "The return for order #{$order->id} has been picked up.",
            'return'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager', 'shipping_manager'],
            $actorId,
            'Return picked up',
            "Return for order #{$order->id} has been picked up and is on the way back.",
            'return'
        );
    }

    public function notifyReturnDeliveredToWarehouse(ReturnRequest $return, int $actorId): void
    {
        $return->loadMissing('order.customer');
        $order = $return->order;

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Return delivered to warehouse',
            "The return for order #{$order->id} has reached the warehouse.",
            'return'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager', 'shipping_manager'],
            $actorId,
            'Return received',
            "Return for order #{$order->id} has been delivered back to the warehouse.",
            'return'
        );
    }

    public function notifyReturnCompleted(ReturnRequest $return, int $actorId): void
    {
        $return->loadMissing('order.customer');
        $order = $return->order;

        $this->notifyUsers(
            $order->customer,
            $actorId,
            'Refund completed',
            "Refund for order #{$order->id} has been completed.",
            'return'
        );

        $this->notifyRoles(
            ['admin', 'warehouse_manager', 'shipping_manager'],
            $actorId,
            'Refund completed',
            "Refund for order #{$order->id} has been completed.",
            'return'
        );
    }

    private function storeForUsers(Collection $users, ?int $fromUserId, string $title, string $message, string $type): void
    {
        $timestamp = now();

        $payload = $users
            ->unique('id')
            ->map(fn (User $user) => [
                'from_user_id' => $fromUserId,
                'role_target' => $user->role,
                'user_id' => $user->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])
            ->all();

        if ($payload !== []) {
            Notification::insert($payload);
        }
    }
}
