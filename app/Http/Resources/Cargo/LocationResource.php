<?php

namespace App\Http\Resources\Cargo;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One end of a route, whole: the exact point AND the country/state/city it
 * falls in. A caller never has to stitch a coordinate from one key together
 * with a city name from another — the Location owns both, so it serves both.
 *
 * There is no trimmed variant. Every audience that may see a cargo at all
 * sees its route the same way, coordinates included; the frontend decides
 * how precisely to draw it.
 */
class LocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'address' => $this->address,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,

            // The raw FKs always travel with the block. The three nested
            // objects below are `whenLoaded()` and vanish the moment someone
            // forgets to eager-load them; a caller that only needs to filter,
            // re-query or prefill a form by city should never depend on that.
            'country_id' => $this->country_id,
            'state_id' => $this->state_id,
            'city_id' => $this->city_id,

            'country' => $this->whenLoaded('country', fn () => $this->country ? [
                'id' => $this->country->id,
                'name' => $this->country->name,
            ] : null),
            'state' => $this->whenLoaded('state', fn () => $this->state ? [
                'id' => $this->state->id,
                'name' => $this->state->name,
            ] : null),
            'city' => $this->whenLoaded('city', fn () => $this->city ? [
                'id' => $this->city->id,
                'name' => $this->city->name,
            ] : null),
        ];
    }
}
