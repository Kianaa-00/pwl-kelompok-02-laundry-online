<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->index('created_at', 'orders_created_at_index');
            $table->index(['status', 'created_at'], 'orders_status_created_at_index');
        });

        Schema::table('tracking_logs', function (Blueprint $table): void {
            $table->index(['order_id', 'created_at'], 'tracking_logs_order_created_index');
        });

        Schema::table('services', function (Blueprint $table): void {
            $table->index('is_active', 'services_is_active_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_created_at_index');
            $table->dropIndex('orders_status_created_at_index');
        });

        Schema::table('tracking_logs', function (Blueprint $table): void {
            $table->dropIndex('tracking_logs_order_created_index');
        });

        Schema::table('services', function (Blueprint $table): void {
            $table->dropIndex('services_is_active_index');
        });
    }
};