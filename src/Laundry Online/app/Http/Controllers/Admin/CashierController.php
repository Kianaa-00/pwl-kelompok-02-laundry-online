<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    public function index()
    {
        $todayOrdersCount = Order::whereDate('created_at', Carbon::today())->count();
        $todayIncome = OrderDetail::whereHas('order', function ($query) {
            $query->whereDate('created_at', Carbon::today());
        })->sum('subtotal');

        $services = Service::where('is_active', true)->orderBy('price_per_kg')->get();

        return view('admin.kasir', compact('todayOrdersCount', 'todayIncome', 'services'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'whatsapp'      => ['required', 'string', 'max:20'],
            'service_id'    => ['required', 'integer', 'exists:services,id'],
            'weight'        => ['required', 'numeric', 'min:0.1', 'max:100'],
        ]);

        $service = Service::where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $unitPrice = (float) $service->price_per_kg;
        $weight = (float) $validated['weight'];
        $subtotal = round($weight * $unitPrice, 2);

        do {
            $resi = 'AMAR-' . random_int(1000, 9999);
        } while (Order::where('resi', $resi)->exists());

        DB::transaction(function () use ($validated, $service, $resi, $weight, $unitPrice, $subtotal) {
            $order = new Order([
                'resi'          => $resi,
                'customer_name' => $validated['customer_name'],
                'whatsapp'      => $validated['whatsapp'],
                'address'       => 'Gerai Amar Laundry (Walk-in)',
                'notes'         => 'Transaksi Kasir POS Tunai',
            ]);
            $order->user_id = null;
            $order->status = 'Sedang Dicuci';
            $order->save();

            $order->orderDetail()->create([
                'service_id' => $service->id,
                'weight'     => $weight,
                'unit_price' => $unitPrice,
                'subtotal'   => $subtotal,
            ]);

            $order->trackingLogs()->create([
                'updated_by'  => Auth::id(),
                'status'      => 'Sedang Dicuci',
                'description' => "Transaksi kasir tunai berhasil dicatat ({$weight} Kg - Rp " . number_format($subtotal, 0, ',', '.') . "). Cucian langsung diproses.",
            ]);
        });

        return redirect()->route('admin.kasir')
            ->with('success', "Transaksi kasir berhasil dicatat! Kode Resi: {$resi} (Total: Rp " . number_format($subtotal, 0, ',', '.') . ").");
    }
}