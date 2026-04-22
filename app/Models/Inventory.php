<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    use HasFactory;

    protected $table = 'oms_inventories';

    protected $fillable = [
        'product_id',
        'available_stock',
        'reserved_stock',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::saved(function (Inventory $inventory): void {
            if ($inventory->relationLoaded('product')) {
                $inventory->product?->updateQuietly(['stock' => $inventory->available_stock]);

                return;
            }

            $inventory->product()->update(['stock' => $inventory->available_stock]);
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function reserveStock(int $quantity): bool
    {
        if ($this->available_stock < $quantity) {
            return false;
        }

        $this->available_stock -= $quantity;
        $this->reserved_stock += $quantity;
        $this->save();

        return true;
    }

    public function releaseReservedStock(int $quantity): void
    {
        $this->reserved_stock -= $quantity;
        $this->available_stock += $quantity;
        $this->save();
    }

    public function confirmStockReduction(int $quantity): void
    {
        $this->reserved_stock -= $quantity;
        $this->save();
    }
}
