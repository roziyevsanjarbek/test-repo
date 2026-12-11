<?php

namespace App\Http\Requests\Carrier\VehicleRental;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexVehicleRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => [
                'nullable',
                'integer',
                'exists:vehicles,id',
            ],

            'driver_id' => [
                'nullable',
                'integer',
                'exists:drivers,id',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'active',
                    'completed',
                    'cancelled',
                ]),
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.integer' => 'vehicle_rental.validation.vehicle_id_integer',
            'vehicle_id.exists' => 'vehicle_rental.validation.vehicle_id_exists',

            'driver_id.integer' => 'vehicle_rental.validation.driver_id_integer',
            'driver_id.exists' => 'vehicle_rental.validation.driver_id_exists',

            'status.in' => 'vehicle_rental.validation.status_invalid',

            'per_page.integer' => 'vehicle_rental.validation.per_page_integer',
            'per_page.min' => 'vehicle_rental.validation.per_page_min',
            'per_page.max' => 'vehicle_rental.validation.per_page_max',
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 15);
    }
}