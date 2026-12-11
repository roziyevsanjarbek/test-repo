<?php

namespace App\Http\Resources\Cargo;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CargoStatusHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value,
            'label' => $this->status?->label(),
            'actor_type' => $this->actor_type,
            'actor_id' => $this->actor_id,
            'occurred_at' => $this->occurred_at?->format('Y-m-d H:i:s'),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'notes' => $this->comment,
            'metadata' => $this->metadata,
        ];
    }
}
