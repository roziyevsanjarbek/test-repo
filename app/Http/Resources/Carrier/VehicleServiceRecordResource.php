<?php

namespace App\Http\Resources\Carrier;

use App\Domain\Driver\Models\VehicleServiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Domain\Driver\Models\VehicleServiceRecord */
class VehicleServiceRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle->id,
                'plate_number' => $this->vehicle->plate_number,
                'brand' => $this->vehicle->brand,
                'model' => $this->vehicle->model,
            ]),
            'type' => $this->type->value,
            'performed_at' => $this->performed_at->toDateString(),
            'completed_at' => $this->completed_at?->toDateString(),
            'in_repair' => $this->isOpenRepair(),
            // Workshop days: to the exit day, or to today while still inside.
            'repair_days' => $this->type->value === 'repair'
                ? (int) $this->performed_at->diffInDays($this->completed_at ?? today())
                : null,
            'mileage_km' => $this->mileage_km,
            'service_place' => $this->service_place,
            'cost' => $this->cost !== null ? (float) $this->cost : null,
            'currency' => $this->whenLoaded('currency', fn () => $this->currency ? [
                'id' => $this->currency->id,
                'code' => $this->currency->code,
            ] : null),
            'next_due_km' => $this->next_due_km,
            'next_due_date' => $this->next_due_date?->toDateString(),
            'details' => $this->details,
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (VehicleServiceItem $item) => [
                'id' => $item->id,
                'component' => $item->component?->value,
                'action' => $item->action?->value,
                'part_name' => $item->part_name,
                'cost' => $item->cost !== null ? (float) $item->cost : null,
                'quantity' => $item->quantity,
                'axle' => $item->axle,
                'side' => $item->side?->value,
                'place' => $item->place?->value,
                'tire_brand' => $item->tire_brand,
                'tire_size' => $item->tire_size,
                'is_new' => $item->is_new,
            ])->all()),
            'files' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($file) => [
                'id' => $file->id,
                'name' => $file->name,
                'url' => $file->url(),
                'mime_type' => $file->mime_type,
                'size' => $file->size,
            ])->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
