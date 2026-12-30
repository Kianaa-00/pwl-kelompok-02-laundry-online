<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'idempotency_key')) {
                $table->string('idempotency_key', 100)->nullable()->unique()->after('resi');
            }

            $table->index(['user_id', 'status', 'created_at'], 'orders_user_status_created_at_index');
        });

        Schema::create('order_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->string('resi', 50)->nullable();
            $table->string('event_type', 30);
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_after_insert');
            DB::unprepared("
                CREATE TRIGGER trg_orders_after_insert
                AFTER INSERT ON orders
                FOR EACH ROW
                BEGIN
                    INSERT INTO order_audit_logs (order_id, resi, event_type, old_status, new_status, created_at)
                    VALUES (NEW.id, NEW.resi, 'INSERT', NULL, NEW.status, NOW());
                END
            ");

            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_after_update');
            DB::unprepared("
                CREATE TRIGGER trg_orders_after_update
                AFTER UPDATE ON orders
                FOR EACH ROW
                BEGIN
                    IF NOT (OLD.status <=> NEW.status) THEN
                        INSERT INTO order_audit_logs (order_id, resi, event_type, old_status, new_status, created_at)
                        VALUES (NEW.id, NEW.resi, 'UPDATE_STATUS', OLD.status, NEW.status, NOW());
                    END IF;
                END
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_after_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_orders_after_update');
        }

        Schema::dropIfExists('order_audit_logs');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_user_status_created_at_index');

            if (Schema::hasColumn('orders', 'idempotency_key')) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            }
        });
    }
};