<?php

namespace App\Http\Resources\Driver;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'carrier' => $this->whenLoaded('carrier', function () {
                return [
                    'id' => $this->carrier->id,
                    'name' => $this->carrier->company_name ?? null,
                ];
            }),

            'carrier_id' => $this->carrier_id,

            'transport_type' => $this->whenLoaded('transportType', function () {
                return [
                    'id' => $this->transportType->id,
                    'name' => $this->transportType->name,
                    'name_ru' => $this->transportType->name_ru,
                    'slug' => $this->transportType->slug,
                    'image_url' => $this->transportType->image_url,
                ];
            }),

            'transport_type_id' => $this->transport_type_id,

            'plate_number' => $this->plate_number,
            'vin' => $this->vin,

            'brand' => $this->brand,
            'model' => $this->model,

            'year' => $this->year,
            'mileage' => $this->mileage,

            'status' => $this->status?->value,
            'status_label' => $this->status?->name,

            'is_available' => $this->is_available,

            'notes' => $this->notes,

            'active_rental' => $this->whenLoaded(
                'activeRental',
                function () {
                    if (!$this->activeRental) {
                        return null;
                    }

                    return [
                        'id' => $this->activeRental->id,
                        'driver_id' => $this->activeRental->driver_id,
                        'started_at' => $this->activeRental->started_at?->toDateString(),
                        'ended_at' => $this->activeRental->ended_at?->toDateString(),
                        'price' => $this->activeRental->price,
                        'status' => $this->activeRental->status?->value,
                        'notes' => $this->activeRental->notes,
                        'driver' => $this->activeRental->relationLoaded('driver') && $this->activeRental->driver
                            ? [
                                'id' => $this->activeRental->driver->id,
                                'fio' => $this->activeRental->driver->fio,
                                'phone_number' => $this->activeRental->driver->phone_number,
                                'avatar' => $this->activeRental->driver->relationLoaded('avatar') && $this->activeRental->driver->avatarFile()
                                    ? ['url' => $this->activeRental->driver->avatarFile()->url()]
                                    : null,
                            ]
                            : null,
                    ];
                }
            ),

            // Service log summary (index/show only): latest oil_change / tire_change /
            // inspection with km_left, days_left, due; repair {open, last}; attention.
            'service' => $this->when($this->resource->getAttribute('service_summary') !== null, fn () => $this->resource->getAttribute('service_summary')),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}
