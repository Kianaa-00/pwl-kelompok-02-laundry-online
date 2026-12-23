<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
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
}