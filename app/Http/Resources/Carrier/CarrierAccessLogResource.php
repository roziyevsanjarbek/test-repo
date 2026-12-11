<?php

namespace App\Http\Resources\Carrier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Domain\Carrier\Models\CarrierAccessLog */
class CarrierAccessLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $before = $this->before ?? [];
        $after = $this->after ?? [];

        return [
            'id' => $this->id,
            'admin' => $this->admin_id ? ['id' => $this->admin_id, 'name' => $this->admin_name] : null,
            'before' => $before,
            'after' => $after,
            // Ready-made for the history list.
            'package_changed' => ($before['package_id'] ?? null) !== ($after['package_id'] ?? null),
            'added' => array_values(array_diff($after['features'] ?? [], $before['features'] ?? [])),
            'removed' => array_values(array_diff($before['features'] ?? [], $after['features'] ?? [])),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
