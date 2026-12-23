<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;

class OrderController extends Controller
{
    public function create()
    {
        $services = Service::where('is_active', true)->orderBy('price_per_kg')->get();

        return view('pesan', compact('services'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'       => ['required', 'string', 'max:255'],
            'whatsapp'   => ['required', 'string', 'max:20'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'weight'     => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'alamat'     => ['required', 'string', 'max:500'],
            'catatan'    => ['nullable', 'string', 'max:500'],
        ]);

        $service = Service::where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        do {
            $resi = 'AMAR-' . random_int(1000, 9999);
        } while (Order::where('resi', $resi)->exists());

        $weight = isset($validated['weight']) ? (float) $validated['weight'] : null;
        $unitPrice = (float) $service->price_per_kg;
        $subtotal = $weight !== null ? round($weight * $unitPrice, 2) : null;

        $order = DB::transaction(function () use ($validated, $service, $resi, $weight, $unitPrice, $subtotal) {
            $statusAwal = 'Menunggu Penjemputan Kurir';

            $order = new Order([
                'resi'          => $resi,
                'customer_name' => $validated['nama'],
                'whatsapp'      => $validated['whatsapp'],
                'address'       => $validated['alamat'],
                'notes'         => $validated['catatan'] ?? null,
            ]);
            $order->user_id = Auth::id();
            $order->status = $statusAwal;
            $order->save();

            $order->orderDetail()->create([
                'service_id' => $service->id,
                'weight'     => $weight,
                'unit_price' => $unitPrice,
                'subtotal'   => $subtotal,
            ]);

            $order->trackingLogs()->create([
                'updated_by'  => Auth::id(),
                'status'      => $statusAwal,
                'description' => 'Pesanan berhasil dibuat dan menunggu penjemputan oleh kurir.',
            ]);

            return $order;
        });

        Session::put('latest_order_resi', $order->resi);

        return redirect()->route('lacak.detail', ['resi' => $order->resi])
            ->with('success', "Pesanan Anda berhasil dikonfirmasi! Kode Resi: {$order->resi}.");
    }

    public function lacakIndex(Request $request)
    {
        $resi = trim((string) $request->input('resi', ''));

        if ($resi === '') {
            $resi = (string) Session::get('latest_order_resi', '');
        }

        if ($resi === '') {
            /** @var \App\Models\User $user */
            $user = $request->user();
            $latest = $user->hasRole('admin')
                ? Order::latest()->first()
                : $user->orders()->latest()->first();

            if ($latest) {
                return $this->renderLacakView($latest->resi);
            }

            return view('lacak');
        }

        return $this->renderLacakView($resi);
    }

    public function lacakDetail(string $resi)
    {
        return $this->renderLacakView($resi);
    }

    private function renderLacakView(string $resi)
    {
        $order = Order::with(['orderDetail.service', 'trackingLogs'])
            ->where('resi', $resi)
            ->first();

        if ($order) {
            Gate::authorize('view', $order);

            $detail = $order->orderDetail;
            $service = $detail?->service;
            $harga = $detail?->unit_price ?? $service?->price_per_kg ?? 0;

            $dummyOrder = [
                'order_code'     => $order->resi,
                'resi'           => $order->resi,
                'customer_name'  => $order->customer_name,
                'nama'           => $order->customer_name,
                'whatsapp'       => $order->whatsapp,
                'no_hp'          => $order->whatsapp,
                'status'         => $order->status,
                'payment_method' => 'Tunai di Tempat (Cash on Delivery)',
                'service'        => $service ? $service->name . ' (Selesai ' . $service->duration . ')' : 'Layanan tidak tersedia',
                'layanan'        => $service ? $service->name . ' (Selesai ' . $service->duration . ')' : 'Layanan tidak tersedia',
                'price_rate'     => 'Rp ' . number_format((float) $harga, 0, ',', '.') . ' / kg',
                'weight'         => $detail?->weight,
                'subtotal'       => $detail?->subtotal,
                'address'        => $order->address,
                'catatan'        => $order->notes ?: 'Tidak ada catatan',
                'created_at'     => $order->created_at ? $order->created_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
            ];

            return view('lacak', compact('dummyOrder'));
        }

        // Tanpa e() agar tidak double escaping saat dirender {{ $errors->first() }}
        return redirect()->route('lacak')
            ->withErrors(['resi' => 'Nomor resi "' . $resi . '" tidak ditemukan. Silakan periksa kembali kode resi Anda.']);
    }
}