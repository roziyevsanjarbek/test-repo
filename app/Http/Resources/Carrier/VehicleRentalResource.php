<?php

namespace App\Http\Resources\Carrier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A driver's use of one of the carrier's vehicles. The driver is reduced to
 * what the carrier needs to see (no tokens or chat ids).
 */
class VehicleRentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'driver_id' => $this->driver_id,
            'status' => $this->status?->value,
            'started_at' => $this->started_at?->toDateString(),
            'ended_at' => $this->ended_at?->toDateString(),
            'notes' => $this->notes,

            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? [
                'id' => $this->vehicle->id,
                'plate_number' => $this->vehicle->plate_number,
                'brand' => $this->vehicle->brand,
                'model' => $this->vehicle->model,
                'transport_type_id' => $this->vehicle->transport_type_id,
            ] : null),

            'driver' => $this->whenLoaded('driver', fn () => $this->driver ? [
                'id' => $this->driver->id,
                'fio' => $this->driver->fio,
                'phone_number' => $this->driver->phone_number,
                'avatar' => $this->driver->relationLoaded('avatar') && $this->driver->avatarFile()
                    ? ['url' => $this->driver->avatarFile()->url()]
                    : null,
            ] : null),

            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
