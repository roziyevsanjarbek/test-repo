<?php

namespace App\Http\Resources\Cargo;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shared across Client/Driver/Carrier — the assignment shape is actor-agnostic.
 */
class CargoAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cargo_trip_job_id' => $this->cargo_trip_job_id,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'assigned_at' => $this->assigned_at?->format('Y-m-d H:i:s'),
            'accepted_at' => $this->accepted_at?->format('Y-m-d H:i:s'),
            'started_at' => $this->started_at?->format('Y-m-d H:i:s'),
            'completed_at' => $this->completed_at?->format('Y-m-d H:i:s'),
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i:s'),
            'cancel_reason' => $this->cancel_reason,
            'notes' => $this->notes,
            'carrier' => $this->whenLoaded('carrier', fn () => $this->carrier ? [
                'id' => $this->carrier->id,
                'company_name' => $this->carrier->company_name,
            ] : null),
            'driver' => $this->whenLoaded('driver', fn () => $this->driver ? [
                'id' => $this->driver->id,
                'name' => $this->driver->fio,
                // The carrier calls its own driver; nobody else gets the number here.
                'phone_number' => $this->when(
                    $request->user('carrier') !== null && (string) $request->user('carrier')->getKey() === (string) $this->carrier_id,
                    fn () => $this->driver->phone_number,
                ),
            ] : null),
            // What was agreed: the trip job's pay.
            'price' => $this->agreedPrice(),
            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? [
                'id' => $this->vehicle->id,
                'plate_number' => $this->vehicle->plate_number,
                'brand' => $this->vehicle->brand,
                'model' => $this->vehicle->model,
            ] : null),
            'trip_job' => CargoTripJobResource::make($this->whenLoaded('tripJob')),
        ];
    }

    private function agreedPrice(): ?array
    {
        if ($this->relationLoaded('tripJob') && $this->tripJob) {
            return [
                'amount' => (float) $this->tripJob->pay_amount,
                'advance_amount' => $this->tripJob->advance_amount !== null ? (float) $this->tripJob->advance_amount : null,
                'currency' => $this->tripJob->payCurrency?->code,
            ];
        }

        return null;
    }
}
