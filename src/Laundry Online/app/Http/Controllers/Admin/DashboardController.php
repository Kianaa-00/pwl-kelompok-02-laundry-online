<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = Cache::remember('dashboard.stats', 300, static function (): array {
            $totalPesanan = Order::count();

            $cucianDiproses = Order::whereIn('status', [
                'pending',
                'Sedang Dicuci',
                'Menunggu Antar',
            ])->count();

            $pendapatanHariIni = (float) OrderDetail::query()
                ->whereHas('order', static function ($q): void {
                    $start = today()->startOfDay();
                    $q->where('created_at', '>=', $start)
                        ->where('created_at', '<', $start->copy()->addDay());
                })
                ->sum('subtotal');

            $pelangganAktif = User::where('role', 'pelanggan')->count();

            return [
                'total_pesanan' => $totalPesanan,
                'pendapatan_hari_ini' => $pendapatanHariIni,
                'cucian_diproses' => $cucianDiproses,
                'pelanggan_aktif' => $pelangganAktif,
            ];
        });

        $recentOrders = Order::with([
            'orderDetail:id,order_id,service_id,weight,subtotal',
            'orderDetail.service:id,name',
        ])
            ->latest()
            ->limit(5)
            ->get()
            ->map(static function (Order $order): array {
                $detail = $order->orderDetail;

                return [
                    'resi' => $order->resi,
                    'nama' => $order->customer_name,
                    'layanan' => $detail?->service?->name ?? '-',
                    'berat' => $detail?->weight !== null ? $detail->weight . ' kg' : '-',
                    'status' => $order->status,
                ];
            })
            ->all();

        return view('admin.dashboardadmn', compact('stats', 'recentOrders'));
    }
}