<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::with([
            'orderDetail:id,order_id,service_id,weight,unit_price,subtotal',
            'orderDetail.service:id,name,price_per_kg,duration',
            'user:id,name,email',
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('resi', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.datapesan', compact('orders'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,Sedang Dicuci,Menunggu Antar,Selesai'],
        ]);

        $order = Order::findOrFail($id);
        $order->status = $validated['status'];
        $order->save();

        $order->trackingLogs()->create([
            'status' => $validated['status'],
            'description' => "Status diperbarui menjadi {$validated['status']}.",
            'updated_by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }
}