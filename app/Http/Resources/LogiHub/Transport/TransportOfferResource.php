<?php
// app/Http/Resources/TransportOfferResource.php

namespace App\Http\Resources\LogiHub\Transport;

use App\Http\Resources\Concerns\HasRatingSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransportOfferResource extends JsonResource
{
    use HasRatingSummary;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'from' => [
                'country_id' => $this->from_country_id,
                'state_id' => $this->from_state_id,
                'city' => $this->whenLoaded('fromCity', fn () => [
                    'id' => $this->fromCity->id,
                    'name' => $this->fromCity->name,
                    'latitude' => (float) $this->fromCity->latitude,
                    'longitude' => (float) $this->fromCity->longitude,
                ]),
            ],
            'to' => [
                'country_id' => $this->to_country_id,
                'state_id' => $this->to_state_id,
                'city' => $this->whenLoaded('toCity', fn () => [
                    'id' => $this->toCity->id,
                    'name' => $this->toCity->name,
                    'latitude' => (float) $this->toCity->latitude,
                    'longitude' => (float) $this->toCity->longitude,
                ]),
            ],

            'capacity_weight' => $this->capacity_weight,
            'capacity_volume' => $this->capacity_volume,

            'transport_type' => $this->whenLoaded('transportType', fn () => [
                'id' => $this->transportType->id,
                'name' => $this->transportType->name,
            ]),

            'available_date' => $this->available_date?->format('Y-m-d'),
            'has_partial_cargo' => $this->has_partial_cargo,
            'additional_info' => $this->additional_info,

            'price' => $this->price,
            'currency' => $this->whenLoaded('currency', fn () => $this->currency ? [
                'id' => $this->currency->id,
                'code' => $this->currency->code,
            ] : null),
            'advance_amount' => $this->advance_amount,
            'payment_type' => $this->payment_type,

            'status' => $this->status,
            'requests_count' => $this->when(isset($this->requests_count), fn () => (int) $this->requests_count),
            'pending_requests_count' => $this->when(isset($this->pending_requests_count), fn () => (int) $this->pending_requests_count),
            'distance_km' => $this->when(isset($this->distance_km), fn () => round($this->distance_km, 1)),

            'owner' => $this->whenLoaded('postable', fn () => $this->postable ? [
                'type' => $this->postable_type,
                'id' => $this->postable_id,
                'name' => method_exists($this->postable, 'getDisplayName') ? $this->postable->getDisplayName() : ($this->postable->name ?? $this->postable->fio ?? null),
                ...$this->ratingSummary($this->postable),
            ] : null),

            'updated_at' => $this->updated_at,
            'created_at' => $this->created_at,
        ];
    }
}
