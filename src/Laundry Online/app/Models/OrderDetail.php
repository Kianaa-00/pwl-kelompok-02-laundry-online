<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
#[Fillable([
    'order_id',
    'service_id',
    'weight',
    'unit_price',
    'subtotal',
])]
class OrderDetail extends Model
{
    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('dashboard.stats'));
        static::deleted(static fn () => Cache::forget('dashboard.stats'));
    }

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
