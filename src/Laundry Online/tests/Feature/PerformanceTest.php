<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_orders_page_is_paginated_and_avoids_n_plus_one(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();

        Order::factory()->count(25)->create()->each(function (Order $order) use ($service): void {
            $order->orderDetail()->create([
                'service_id' => $service->id,
                'weight' => 2.5,
                'unit_price' => $service->price_per_kg,
                'subtotal' => 2.5 * $service->price_per_kg,
            ]);
        });

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($admin)
            ->get(route('admin.datapesan'))
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Dengan eager loading + paginate(15), jumlah query harus konstan rendah (bukan 25+ query N+1)
        $this->assertLessThanOrEqual(
            12,
            $queryCount,
            "Terdeteksi potensi N+1 query pada /admin/datapesan (total query: {$queryCount})."
        );

        $orders = $response->viewData('orders');
        $this->assertSame(15, $orders->perPage());
        $this->assertCount(15, $orders->items());
        $this->assertSame(25, $orders->total());
    }

    public function test_api_orders_caps_per_page_at_100(): void
    {
        $user = User::factory()->pelanggan()->create();
        $service = Service::factory()->create();

        Order::factory()->count(20)->create(['user_id' => $user->id])->each(function (Order $order) use ($service): void {
            $order->orderDetail()->create([
                'service_id' => $service->id,
                'weight' => 1.0,
                'unit_price' => $service->price_per_kg,
                'subtotal' => $service->price_per_kg,
            ]);
        });

        Sanctum::actingAs($user);

        $response = $this->getJson(route('api.orders.index', ['per_page' => 500]))
            ->assertOk();

        $response->assertJsonPath('meta.per_page', 100);
        $response->assertJsonPath('meta.total', 20);
    }

    public function test_dashboard_stats_are_cached_and_invalidated_when_order_changes(): void
    {
        Cache::forget('dashboard.stats');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertTrue(Cache::has('dashboard.stats'));

        // Saat order baru disimpan, event booted() harus menghapus cache dashboard.stats
        Order::factory()->create();
        $this->assertFalse(Cache::has('dashboard.stats'));
    }

    public function test_performance_indexes_exist_on_database_tables(): void
    {
        $this->assertTrue(Schema::hasIndex('orders', 'orders_created_at_index'));
        $this->assertTrue(Schema::hasIndex('orders', 'orders_status_created_at_index'));
        $this->assertTrue(Schema::hasIndex('tracking_logs', 'tracking_logs_order_created_index'));
        $this->assertTrue(Schema::hasIndex('services', 'services_is_active_index'));
    }
}