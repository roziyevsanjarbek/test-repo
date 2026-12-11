<?php
// app/Http/Resources/SavedSearchResource.php

namespace App\Http\Resources\LogiHub\SavedSearch;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SavedSearchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'search_type' => $this->search_type,

            'from_city' => $this->whenLoaded('fromCity', fn () => $this->fromCity ? [
                'id' => $this->fromCity->id,
                'name' => $this->fromCity->name,
            ] : null),
            'to_city' => $this->whenLoaded('toCity', fn () => $this->toCity ? [
                'id' => $this->toCity->id,
                'name' => $this->toCity->name,
            ] : null),

            'filters' => $this->filters,

            'is_active' => $this->is_active,
            'notify_push' => $this->notify_push,
            'notify_telegram' => $this->notify_telegram,

            'matches_count' => $this->matches_count,
            'last_notified_at' => $this->last_notified_at,

            'created_at' => $this->created_at,
        ];
    }
}
