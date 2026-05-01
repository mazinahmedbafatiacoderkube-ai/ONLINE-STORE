<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    protected $table = 'oms_shipments';

    protected $fillable = [
        'order_id',
        'shipping_manager_id',
        'delivery_agent_id',
        'status',
        'tracking_number',
        'assigned_at',
        'out_for_delivery_at',
        'delivered_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'out_for_delivery_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shippingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipping_manager_id');
    }

    public function deliveryAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_agent_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DeliveryLog::class);
    }

    public function addLog(string $status, int $userId): DeliveryLog
    {
        return $this->logs()->create([
            'status' => $status,
            'updated_by' => $userId,
        ]);
    }

    public function updateShipmentStatus(string $status, int $userId): void
    {
        if ($this->status === 'delivered' && $status !== 'delivered') {
            throw new \RuntimeException('Delivered shipments are final and cannot be modified.');
        }

        $this->status = $status;

        if ($status === 'assigned' && ! $this->assigned_at) {
            $this->assigned_at = now();
        }

        if ($status === 'out_for_delivery') {
            $this->out_for_delivery_at = now();
        }

        if ($status === 'delivered') {
            $this->delivered_at = now();
        }

        $this->save();
        $this->addLog($status, $userId);
    }
}
