<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'user';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'warehouse_manager', 'shipping_manager', 'delivery_agent'], true);
    }

    public function isWarehouseManager(): bool
    {
        return $this->role === 'warehouse_manager';
    }

    public function isShippingManager(): bool
    {
        return $this->role === 'shipping_manager';
    }

    public function isDeliveryAgent(): bool
    {
        return $this->role === 'delivery_agent';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function shipmentsAsManager(): HasMany
    {
        return $this->hasMany(Shipment::class, 'shipping_manager_id');
    }

    public function shipmentsAsAgent(): HasMany
    {
        return $this->hasMany(Shipment::class, 'delivery_agent_id');
    }

    public function managedReturns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'handled_by');
    }

    public function assignedReturns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'assigned_delivery_agent_id');
    }

    public function pickedUpReturns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'return_pickup_agent_id');
    }

    public function refundProcessedReturns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'refund_processed_by');
    }

    public function receivedNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function sentNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'from_user_id');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }
}
