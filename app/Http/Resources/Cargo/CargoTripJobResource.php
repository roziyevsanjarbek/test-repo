<?php

namespace App\Http\Resources\Cargo;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shared across Carrier (own postings) and Driver (browsing/applications).
 * Two shapes:
 * - internal (`cargo_id` set): `cargo` carries the full route/weight/dates,
 *   reused as-is (see CargoTripJob's docblock — never duplicated here).
 * - external (`cargo_id` null): `route` is this table's own minimal copy of
 *   the same shape, since there is no Cargo to read it from.
 */
class CargoTripJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'route' => [
                'cargo_name' => $this->cargo_name,
                'from' => $this->whenLoaded('fromLocation', fn () => LocationResource::make($this->fromLocation)),
                'to' => $this->whenLoaded('toLocation', fn () => LocationResource::make($this->toLocation)),
                'weight' => $this->weight !== null ? (float) $this->weight : null,
                'transport_type' => $this->whenLoaded('transportType', fn () => $this->transportType ? [
                    'id' => $this->transportType->id,
                    'name' => $this->transportType->name,
                ] : null),
                'loading_at' => $this->loading_at?->format('Y-m-d H:i:s'),
                'unloading_at' => $this->unloading_at?->format('Y-m-d H:i:s'),
            ],

            'pay_amount' => (float) $this->pay_amount,
            'pay_currency' => $this->whenLoaded('payCurrency', fn () => $this->payCurrency ? [
                'id' => $this->payCurrency->id,
                'code' => $this->payCurrency->code,
                'symbol' => $this->payCurrency->symbol,
            ] : null),
            'advance_amount' => $this->advance_amount !== null ? (float) $this->advance_amount : null,
            'payment_terms' => $this->payment_terms,
            'requirements' => $this->requirements,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'published_at' => $this->published_at?->format('Y-m-d H:i:s'),
            'expires_at' => $this->expires_at?->format('Y-m-d H:i:s'),
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i:s'),
            'cancel_reason' => $this->cancel_reason,
            'applications_count' => $this->when(isset($this->applications_count), fn () => $this->applications_count),
            'pending_applications_count' => $this->when(isset($this->pending_applications_count), fn () => $this->pending_applications_count),
            'carrier' => $this->whenLoaded('carrier', fn () => $this->carrier ? [
                'id' => $this->carrier->id,
                'company_name' => $this->carrier->company_name,
            ] : null),
            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? [
                'id' => $this->vehicle->id,
                'plate_number' => $this->vehicle->plate_number,
                'brand' => $this->vehicle->brand,
                'model' => $this->vehicle->model,
            ] : null),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
