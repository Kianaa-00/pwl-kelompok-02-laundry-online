<?php

namespace App\Models;

use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


#[Fillable([
    'resi',
    'customer_name',
    'whatsapp',
    'address',
    'notes',
    'idempotency_key',
])]
class Order extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('dashboard.stats'));
        static::deleted(static fn () => Cache::forget('dashboard.stats'));
    }
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderDetail(): HasOne
    {
        return $this->hasOne(OrderDetail::class);
    }

    public function trackingLogs(): HasMany
    {
        return $this->hasMany(TrackingLog::class);
    }

  
}