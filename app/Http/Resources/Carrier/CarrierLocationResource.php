<?php

namespace App\Http\Resources\Carrier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarrierLocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'address_line1' => $this->address_line1,
            'city' => $this->city,
            'region' => $this->region,

            'phone' => $this->phone,
            'is_primary' => (bool) $this->is_primary,

            'contacts' => CarrierContactResource::collection(
                $this->whenLoaded('contacts')
            ),

            'created_at' => $this->formatDateTime($this->created_at),
            'updated_at' => $this->formatDateTime($this->updated_at),
        ];
    }

    protected function formatDateTime($value): ?string
    {
        return $value?->format('Y-m-d H:i:s');
    }
}