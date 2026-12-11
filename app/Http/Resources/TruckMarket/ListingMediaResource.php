<?php

namespace App\Http\Resources\TruckMarket;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingMediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'media_type' => $this->media_type?->value,
            'category' => $this->category?->value,
            'sort_order' => $this->sort_order,
            'url' => $this->attachment?->url(),
            'mime_type' => $this->attachment?->mime_type,
        ];
    }
}
