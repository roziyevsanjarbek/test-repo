<?php

namespace App\Http\Resources\Employee;

use App\Http\Resources\Carrier\CarrierResource;
use App\Http\Resources\Carrier\DriverProfileResource;
use App\Http\Resources\Job\VacancyApplicationResource;
use App\Http\Resources\Job\VacancyResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'carrier_id' => $this->carrier_id,
            'driver_id' => $this->driver_id,
            'vacancy_id' => $this->vacancy_id,
            'vacancy_application_id' => $this->vacancy_application_id,

            'employee_number' => $this->employee_number,

            'status' => $this->status?->value,
            'status_label' => method_exists($this->status, 'label')
                ? $this->status?->label()
                : null,

            'source' => $this->source,
            'position' => $this->position,
            'employment_type' => $this->employment_type,

            'salary' => $this->salary,
            'salary_currency' => $this->salary_currency,
            'pay_period' => $this->pay_period?->value,

            'started_at' => $this->started_at?->format('Y-m-d'),
            'ended_at' => $this->ended_at?->format('Y-m-d'),

            'termination_type' => $this->termination_type?->value,
            'termination_reason' => $this->termination_reason,

            'notes' => $this->notes,
            'meta' => $this->meta,

            'carrier' => CarrierResource::make(
                $this->whenLoaded('carrier')
            ),

            'driver' => DriverProfileResource::make(
                $this->whenLoaded('driver')
            ),

            'vacancy' => VacancyResource::make(
                $this->whenLoaded('vacancy')
            ),

            'application' => VacancyApplicationResource::make(
                $this->whenLoaded('application')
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