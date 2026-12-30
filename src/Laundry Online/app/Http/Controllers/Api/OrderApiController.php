<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Order::with([
            'orderDetail:id,order_id,service_id,weight,unit_price,subtotal',
            'orderDetail.service:id,name,price_per_kg,duration',
            'trackingLogs:id,order_id,status,description,created_at',
        ])->latest();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return OrderResource::collection($query->paginate($perPage));
    }

    public function show(string $resi): OrderResource
    {
        $order = Order::with([
            'orderDetail:id,order_id,service_id,weight,unit_price,subtotal',
            'orderDetail.service:id,name,price_per_kg,duration',
            'trackingLogs:id,order_id,status,description,created_at',
        ])->where('resi', $resi)->firstOrFail();

        Gate::authorize('view', $order);

        return new OrderResource($order);
    }

    public function store(Request $request)
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        if (! $idempotencyKey) {
            return response()->json([
                'message' => 'Header Idempotency-Key wajib diisi.',
            ], 422);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'whatsapp'      => 'required|string|max:20',
            'address'       => 'required|string',
            'notes'         => 'nullable|string',
        ]);

        try {
            $order = DB::transaction(function () use ($request, $validated, $idempotencyKey) {
                User::query()->whereKey($request->user()->id)->lockForUpdate()->first();

                $existing = Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return null;
                }

                    $order = new Order([
                        'resi'            => 'AMAR-' . strtoupper(bin2hex(random_bytes(3))),
                        'idempotency_key' => $idempotencyKey,
                        'customer_name'   => $validated['customer_name'],
                        'whatsapp'        => $validated['whatsapp'],
                        'address'         => $validated['address'],
                        'notes'           => $validated['notes'] ?? null,
                    ]);

                    $order->user_id = $request->user()->id;
                    $order->status  = 'pending';
                    $order->save();

                    return $order;
            }, 3);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return response()->json([
                    'message' => 'Duplicate request rejected (idempotency_key sudah digunakan).',
                ], 409);
            }

            throw $e;
        }

        if (! $order) {
            return response()->json([
                'message' => 'Duplicate request rejected (idempotency_key sudah digunakan).',
            ], 409);
        }

        return response()->json([
            'message' => 'Order berhasil dibuat.',
            'data'    => $order,
        ], 201);
    }
}