<?php

namespace App\Http\Resources\Cargo;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shared across Carrier (reviewing applications on its own trip job) and
 * Driver (viewing its own submitted applications) — same entity, same shape.
 */
class CargoTripApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cargo_trip_job_id' => $this->cargo_trip_job_id,
            'driver' => $this->whenLoaded('driver', fn () => $this->driver ? [
                'id' => $this->driver->id,
                'name' => $this->driver->fio,
                'phone_number' => $this->driver->phone_number,
                'avatar' => $this->driver->relationLoaded('avatar') && $this->driver->avatarFile()
                    ? ['url' => $this->driver->avatarFile()->url()]
                    : null,
                'rating' => $this->driver->rating_avg !== null ? (float) $this->driver->rating_avg : null,
                'rating_count' => (int) $this->driver->rating_count,
                'experience_years' => $this->driver->relationLoaded('resume') ? $this->driver->resume?->experienceYears : null,
            ] : null),
            'message' => $this->message,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'rejection_reason' => $this->rejection_reason,
            'responded_at' => $this->responded_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'job' => CargoTripJobResource::make($this->whenLoaded('job')),
        ];
    }
}
