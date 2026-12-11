<?php

namespace App\Http\Resources\Common;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransportTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'name_ru' => $this->name_ru,
            'slug' => $this->slug,

            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,

            'tonnage' => $this->tonnage,
            'volume' => $this->volume,

            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,

            'image_url' => $this->image_url,
            'translations' => $this->translations,

        ];
    }
}