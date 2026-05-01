<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'oms_payments';

    protected $fillable = [
        'order_id',
        'amount',
        'payment_method',
        'status',
        'transaction_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function markAsPaid(): void
    {
        if (! auth()->user()?->isAdmin()) {
            throw new \RuntimeException('Only the owner/admin can update payment manually.');
        }

        $this->status = 'paid';
        $this->save();

        $this->order->payment_status = 'paid';
        $this->order->save();
    }
}
