<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderApiController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $query = Order::with('orderDetail.service')->latest();

        if (! $user->hasRole('admin')) {
            $query->where('user_id', $user->id);
        }

        $orders = $query->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => OrderResource::collection($orders->items()),
            'meta'    => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }

    public function show(string $resi)
    {
        $order = Order::with(['orderDetail.service', 'trackingLogs'])
            ->where('resi', $resi)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Resi tidak ditemukan.',
            ], 404);
        }

        Gate::authorize('view', $order);

        return response()->json([
            'success' => true,
            'data'    => new OrderResource($order),
        ]);
    }
}