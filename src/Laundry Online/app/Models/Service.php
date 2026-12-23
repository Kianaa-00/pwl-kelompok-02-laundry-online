<?php

namespace App\Models;

use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
#[Fillable([
    'name',
    'description',
    'price_per_kg',
    'duration',
    'is_active',
])]
class Service extends Model
{
    use HasFactory;
    
    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('services.active'));
        static::deleted(static fn () => Cache::forget('services.active'));
    }
    
    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

 

}
