<?php

namespace App\Http\Requests\Carrier\VehicleRental;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carrierId = $this->user('carrier')?->id;

        return [
            'vehicle_id' => [
                'required',
                'integer',
                // Ownership check baked into the exists lookup — a vehicle_id
                // belonging to another carrier simply doesn't exist for this
                // rule, never leaking whether the id exists at all.
                Rule::exists('vehicles', 'id')->where(fn ($query) => $query->where('carrier_id', $carrierId)),
            ],

            'driver_id' => [
                'required',
                'integer',
                // Drivers live in IziDriver, not in this database: an active
                // employment of this carrier (checked below) is the proof.
                function ($attribute, $value, $fail) use ($carrierId) {
                    $isEmployed = Employee::query()
                        ->where('carrier_id', $carrierId)
                        ->where('driver_id', $value)
                        ->where('status', EmployeeStatus::ACTIVE->value)
                        ->exists();

                    if (!$isEmployed) {
                        $fail('vehicle_rental.validation.driver_not_employed');
                    }
                },
            ],

            'started_at' => [
                'nullable',
                'date',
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
            'vehicle_id.required' => 'vehicle_rental.validation.vehicle_id_required',
            'vehicle_id.integer' => 'vehicle_rental.validation.vehicle_id_integer',
            'vehicle_id.exists' => 'vehicle_rental.validation.vehicle_id_exists',

            'driver_id.required' => 'vehicle_rental.validation.driver_id_required',
            'driver_id.integer' => 'vehicle_rental.validation.driver_id_integer',

            'started_at.date' => 'vehicle_rental.validation.started_at_date',

            'notes.string' => 'vehicle_rental.validation.notes_string',
        ];
    }
}