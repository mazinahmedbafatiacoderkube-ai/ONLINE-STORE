<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $table = 'oms_orders';

    protected $fillable = [
        'customer_id',
        'status',
        'total_amount',
        'shipping_address',
        'phone',
        'payment_status',
        'packed_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'packed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function returnRequest(): HasOne
    {
        return $this->hasOne(ReturnRequest::class, 'order_id');
    }

    public function updateStatus(string $status): void
    {
        if ($this->status === 'delivered' && $status !== 'delivered') {
            throw new \RuntimeException('Delivered orders are final and cannot be modified.');
        }

        $this->status = $status;
        $this->save();
    }

    public function trackingStatus(): string
    {
        $shipmentStatus = $this->shipment?->status;

        return match (true) {
            in_array($this->status, ['delivered', 'returned', 'failed'], true) => $this->status,
            $shipmentStatus === 'delivered' => 'delivered',
            $this->status === 'out_for_delivery' || $shipmentStatus === 'out_for_delivery' => 'out_for_delivery',
            $this->status === 'assigned' || $shipmentStatus === 'assigned' => 'assigned',
            $this->status === 'confirmed' => 'confirmed',
            default => 'pending',
        };
    }

    public function trackingStatusLabel(): string
    {
        return Str::headline(str_replace('_', ' ', $this->trackingStatus()));
    }
}
