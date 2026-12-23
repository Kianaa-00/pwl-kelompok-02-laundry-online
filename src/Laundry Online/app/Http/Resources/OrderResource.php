<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $detail = $this->orderDetail;
        $service = $detail?->service;

        return [
            'resi'          => $this->resi,
            'customer_name' => $this->customer_name,
            'whatsapp'      => $this->whatsapp,
            'address'       => $this->address,
            'notes'         => $this->notes,
            'status'        => $this->status,
            'service'       => $service ? [
                'id'           => $service->id,
                'name'         => $service->name,
                'duration'     => $service->duration,
                'price_per_kg' => (float) $service->price_per_kg,
            ] : null,
            'weight'        => $detail?->weight !== null ? (float) $detail->weight : null,
            'unit_price'    => $detail?->unit_price !== null ? (float) $detail->unit_price : null,
            'subtotal'      => $detail?->subtotal !== null ? (float) $detail->subtotal : null,
            'tracking_logs' => $this->whenLoaded('trackingLogs', fn () => $this->trackingLogs->map(fn ($log) => [
                'status'      => $log->status,
                'description' => $log->description,
                'created_at'  => $log->created_at?->toIso8601String(),
            ])),
            'created_at'    => $this->created_at?->toIso8601String(),
        ];
    }
}