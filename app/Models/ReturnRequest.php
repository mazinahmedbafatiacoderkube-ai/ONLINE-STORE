<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function statusLabel(): string
    {
        return Str::headline(str_replace('_', ' ', $this->status));
    }

    public function canBeAssigned(): bool
    {
        return in_array($this->status, ['pending', 'pickup_assigned'], true);
    }

    public function isActivePickup(): bool
    {
        return in_array($this->status, ['pickup_assigned', 'picked_up'], true);
    }
}
