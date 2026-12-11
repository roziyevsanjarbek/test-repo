<?php

namespace App\Http\Requests\Carrier\VehicleRental;

use App\Domain\Driver\Enums\VehicleRentalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vehicleRental = $this->route('vehicleRental');

        return [
            'status' => [
                'required',
                Rule::in([
                    VehicleRentalStatus::COMPLETED->value,
                    VehicleRentalStatus::CANCELLED->value,
                ]),
            ],

            'ended_at' => [
                'nullable',
                'date',
                'after_or_equal:' . $vehicleRental->started_at->format('Y-m-d'),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'vehicle_rental.validation.status_required',
            'status.in' => 'vehicle_rental.validation.status_invalid',

            'ended_at.date' => 'vehicle_rental.validation.ended_at_date',
            'ended_at.after_or_equal' => 'vehicle_rental.validation.ended_at_before_started_at',

            'notes.string' => 'vehicle_rental.validation.notes_string',
        ];
    }
}