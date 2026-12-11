<?php

namespace App\Http\Requests\Driver;

use App\Domain\Driver\Enums\VehicleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vehicle = $this->route('vehicle');
        $vehicleId = is_object($vehicle) ? $vehicle->id : $vehicle;

        return [
            'transport_type_id' => [
                'required',
                'integer',
                'exists:transport_types,id',
            ],

            'plate_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vehicles', 'plate_number')
                    ->ignore($vehicleId),
            ],

            'vin' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('vehicles', 'vin')
                    ->ignore($vehicleId),
            ],

            'brand' => [
                'nullable',
                'string',
                'max:100',
            ],

            'model' => [
                'nullable',
                'string',
                'max:100',
            ],

            'year' => [
                'nullable',
                'integer',
                'min:1900',
                'max:' . now()->year + 1,
            ],

            'mileage' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'status' => [
                'required',
                Rule::enum(VehicleStatus::class),
            ],

            'is_available' => [
                'sometimes',
                'boolean',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'transport_type_id.required' => 'vehicle.validation.transport_type_id_required',
            'transport_type_id.integer' => 'vehicle.validation.transport_type_id_integer',
            'transport_type_id.exists' => 'vehicle.validation.transport_type_id_exists',

            'plate_number.required' => 'vehicle.validation.plate_number_required',
            'plate_number.string' => 'vehicle.validation.plate_number_string',
            'plate_number.max' => 'vehicle.validation.plate_number_max',
            'plate_number.unique' => 'vehicle.validation.plate_number_unique',

            'vin.string' => 'vehicle.validation.vin_string',
            'vin.max' => 'vehicle.validation.vin_max',
            'vin.unique' => 'vehicle.validation.vin_unique',

            'brand.string' => 'vehicle.validation.brand_string',
            'brand.max' => 'vehicle.validation.brand_max',

            'model.string' => 'vehicle.validation.model_string',
            'model.max' => 'vehicle.validation.model_max',

            'year.integer' => 'vehicle.validation.year_integer',
            'year.min' => 'vehicle.validation.year_min',
            'year.max' => 'vehicle.validation.year_max',

            'mileage.numeric' => 'vehicle.validation.mileage_numeric',
            'mileage.min' => 'vehicle.validation.mileage_min',

            'status.required' => 'vehicle.validation.status_required',
            'status.enum' => 'vehicle.validation.status_invalid',

            'is_available.boolean' => 'vehicle.validation.is_available_boolean',

            'notes.string' => 'vehicle.validation.notes_string',
            'notes.max' => 'vehicle.validation.notes_max',
        ];
    }
}

// {
//   "vehicle": {
//     "validation": {
//       "transport_type_id_required": "Transport turini tanlash shart.",
//       "transport_type_id_integer": "Transport turi ID raqami butun son bo‘lishi kerak.",
//       "transport_type_id_exists": "Tanlangan transport turi topilmadi.",

//       "plate_number_required": "Davlat raqami kiritilishi shart.",
//       "plate_number_string": "Davlat raqami matn ko‘rinishida bo‘lishi kerak.",
//       "plate_number_max": "Davlat raqami 50 ta belgidan oshmasligi kerak.",
//       "plate_number_unique": "Ushbu davlat raqami bilan transport vositasi allaqachon mavjud.",

//       "vin_string": "VIN kodi matn ko‘rinishida bo‘lishi kerak.",
//       "vin_max": "VIN kodi 100 ta belgidan oshmasligi kerak.",
//       "vin_unique": "Ushbu VIN kodi bilan transport vositasi allaqachon mavjud.",

//       "brand_string": "Ishlab chiqaruvchi nomi matn ko‘rinishida bo‘lishi kerak.",
//       "brand_max": "Ishlab chiqaruvchi nomi 100 ta belgidan oshmasligi kerak.",

//       "model_string": "Model nomi matn ko‘rinishida bo‘lishi kerak.",
//       "model_max": "Model nomi 100 ta belgidan oshmasligi kerak.",

//       "year_integer": "Ishlab chiqarilgan yil butun son bo‘lishi kerak.",
//       "year_min": "Ishlab chiqarilgan yil 1900 yildan kichik bo‘lishi mumkin emas.",
//       "year_max": "Ishlab chiqarilgan yil kelgusi yildan oshmasligi kerak.",

//       "mileage_numeric": "Yurgan masofa son bo‘lishi kerak.",
//       "mileage_min": "Yurgan masofa 0 dan kam bo‘lishi mumkin emas.",

//       "status_required": "Transport holatini tanlash shart.",
//       "status_invalid": "Transport holati noto‘g‘ri.",

//       "is_available_boolean": "Mavjudlik holati true yoki false bo‘lishi kerak.",

//       "notes_string": "Izoh matn ko‘rinishida bo‘lishi kerak.",
//       "notes_max": "Izoh 5000 ta belgidan oshmasligi kerak."
//     }
//   }
// }