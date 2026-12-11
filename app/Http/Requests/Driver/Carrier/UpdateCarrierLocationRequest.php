<?php

namespace App\Http\Requests\Driver\Carrier;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCarrierLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'address_line1' => [
                'sometimes',
                'string',
                'max:255',
            ],


            'city' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'region' => [
                'sometimes',
                'string',
                'max:255',
            ],


            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],



            'is_primary' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'validation.carrier.location.name.string',
            'name.max' => 'validation.carrier.location.name.max',

            'address_line1.string' => 'validation.carrier.location.address_line1.string',
            'address_line1.max' => 'validation.carrier.location.address_line1.max',


            'city.string' => 'validation.carrier.location.city.string',
            'city.max' => 'validation.carrier.location.city.max',

            'region.string' => 'validation.carrier.location.region.string',
            'region.max' => 'validation.carrier.location.region.max',


            'phone.string' => 'validation.carrier.location.phone.string',
            'phone.max' => 'validation.carrier.location.phone.max',


            'is_primary.boolean' => 'validation.carrier.location.is_primary.boolean',
        ];
    }
}
