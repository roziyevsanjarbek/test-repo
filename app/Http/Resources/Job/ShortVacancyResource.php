<?php

namespace App\Http\Resources\Job;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShortVacancyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'employment_type' => $this->employment_type,
            'salary_from' => $this->salary_from,
            'salary_to' => $this->salary_to,
            'salary_currency' => $this->salary_currency,
            'status' => $this->status,
            'published_at' => $this->published_at?->format('Y-m-d H:i:s'),
            // the driver's own application list loads it: whom they applied to
            'carrier' => $this->whenLoaded('carrier', fn () => $this->carrier ? [
                'id' => $this->carrier->id,
                'company_name' => $this->carrier->company_name,
            ] : null),
        ];
    }
}