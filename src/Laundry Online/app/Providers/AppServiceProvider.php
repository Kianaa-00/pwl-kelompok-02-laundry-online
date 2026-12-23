<?php

namespace App\Providers;

use App\Models\Order;
use App\Policies\OrderPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Deteksi query N+1 secara otomatis di local/testing (aman untuk production).
        Model::preventLazyLoading(! app()->isProduction());

        // Daftarkan OrderPolicy secara eksplisit
        Gate::policy(Order::class, OrderPolicy::class);
    }
}