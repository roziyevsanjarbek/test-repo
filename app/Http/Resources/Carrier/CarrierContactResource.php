<?php

namespace App\Http\Resources\Carrier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarrierContactResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'title' => $this->title,

            'phone' => $this->phone,
            'email' => $this->email,
            'is_primary' => (bool) $this->is_primary,

            'created_at' => $this->formatDateTime($this->created_at),
            'updated_at' => $this->formatDateTime($this->updated_at),
        ];
    }

    protected function formatDateTime($value): ?string
    {
        return $value?->format('Y-m-d H:i:s');
    }
}