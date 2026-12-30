<?php

use App\Models\Order;
use Illuminate\Support\Facades\DB;

$beforeOrders = Order::count();
$beforeLogs = DB::table('order_audit_logs')->count();
$rolledBack = false;

try {
    DB::transaction(function () {
        $order = new Order([
            'resi'          => 'AMAR-RBTEST',
            'customer_name' => 'Uji Rollback',
            'whatsapp'      => '081200000000',
            'address'       => 'Jl. Uji Rollback',
        ]);
        $order->status = 'pending';
        $order->save();

        // Paksa kegagalan di tengah transaksi sebelum COMMIT
        throw new RuntimeException('FORCED_ROLLBACK');
    }, 3);
} catch (RuntimeException $e) {
    $rolledBack = true;
    dump($e->getMessage());
}

$afterOrders = Order::count();
$afterLogs = DB::table('order_audit_logs')->count();

dump([
    'before_orders' => $beforeOrders,
    'after_orders'  => $afterOrders,
    'before_logs'   => $beforeLogs,
    'after_logs'    => $afterLogs,
    'rolled_back'   => $rolledBack,
]);
