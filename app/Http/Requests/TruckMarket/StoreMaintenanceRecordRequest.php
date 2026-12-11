<?php

namespace App\Http\Requests\TruckMarket;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'part_name' => ['required', 'string', 'max:100'],
            'action_taken' => ['required', 'string', 'max:100'],
            'service_date' => ['nullable', 'date'],
            'mileage_at_service' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
