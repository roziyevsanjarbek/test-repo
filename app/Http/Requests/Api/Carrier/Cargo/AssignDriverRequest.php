<?php

namespace App\Http\Requests\Api\Carrier\Cargo;

use Illuminate\Foundation\Http\FormRequest;

class AssignDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Drivers live in IziDriver; the action checks the driver is this carrier's active employee.
            'driver_id' => ['required', 'integer'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ];
    }
}
