<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ReturnRequest extends Model
{
    use HasFactory;

    protected $table = 'oms_returns';

    protected $fillable = [
        'order_id',
        'reason',
        'status',
        'handled_by',
        'assigned_delivery_agent_id',
        'return_pickup_agent_id',
        'refund_processed_by',
        'refund_status',
        'is_active',
        'pickup_assigned_at',
        'picked_up_at',
        'delivered_to_warehouse_at',
        'refunded_at',
    ];

    protected $casts = [
        'pickup_assigned_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_to_warehouse_at' => 'datetime',
        'refunded_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function assignedDeliveryAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_delivery_agent_id');
    }

    public function pickupAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'return_pickup_agent_id');
    }

    public function refundProcessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_processed_by');
    }

    public function chat(): HasOne
    {
        return $this->hasOne(Chat::class, 'return_request_id');
    }

    public function statusLabel(): string
    {
        return Str::headline(str_replace('_', ' ', $this->status));
    }

    public function canBeAssigned(): bool
    {
        return $this->is_active && in_array($this->status, ['pending', 'rejected'], true);
    }

    public function isActivePickup(): bool
    {
        return in_array($this->status, ['pickup_assigned', 'picked_up'], true);
    }

    public function isRefundCompleted(): bool
    {
        return $this->refund_status === 'completed';
    }
}
