<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\TrackingLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'resi' => $this->resi,
            'customer_name' => $this->customer_name,
            'whatsapp' => $this->whatsapp,
            'address' => $this->address,
            'notes' => $this->notes,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'detail' => $this->whenLoaded('orderDetail', function (): ?array {
                $detail = $this->orderDetail;
                if ($detail === null) {
                    return null;
                }

                return [
                    'service_id' => $detail->service_id,
                    'service_name' => $detail->service?->name,
                    'weight' => $detail->weight !== null ? (float) $detail->weight : null,
                    'unit_price' => (float) $detail->unit_price,
                    'subtotal' => $detail->subtotal !== null ? (float) $detail->subtotal : null,
                ];
            }),
            'tracking_logs' => $this->whenLoaded('trackingLogs', function (): array {
                return $this->trackingLogs
                    ->map(static fn (TrackingLog $log): array => [
                        'status' => $log->status,
                        'description' => $log->description,
                        'created_at' => $log->created_at?->toIso8601String(),
                    ])
                    ->values()
                    ->all();
            }),
        ];
    }
}