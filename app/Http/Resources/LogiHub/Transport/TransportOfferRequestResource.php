<?php

namespace App\Http\Resources\LogiHub\Transport;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransportOfferRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value,
            'cargo_weight' => $this->cargo_weight,
            'cargo_volume' => $this->cargo_volume,
            'message' => $this->message,
            'rejection_reason' => $this->rejection_reason,
            'responded_at' => $this->responded_at,
            'completed_at' => $this->completed_at,

            'requester' => $this->whenLoaded('requester', fn () => [
                'type' => $this->requester_type,
                'id' => $this->requester_id,
                'name' => method_exists($this->requester, 'getDisplayName') ? $this->requester->getDisplayName() : ($this->requester->name ?? $this->requester->fio ?? null),
                // Cached on drivers/carriers by ReviewObserver — no extra query per row.
                'rating' => $this->requester->rating_avg !== null ? (float) $this->requester->rating_avg : null,
                'rating_count' => (int) ($this->requester->rating_count ?? 0),
            ]),

            'transport_offer' => $this->whenLoaded('transportOffer', fn () => new TransportOfferResource($this->transportOffer)),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
