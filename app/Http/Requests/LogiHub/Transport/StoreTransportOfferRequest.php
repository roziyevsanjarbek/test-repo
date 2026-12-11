<?php
// app/Http/Requests/Transport/StoreTransportOfferRequest.php

namespace App\Http\Requests\LogiHub\Transport;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransportOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_country_id' => ['required', 'integer', 'exists:countries,id'],
            'from_state_id' => ['nullable', 'integer', 'exists:states,id'],
            'from_city_id' => ['required', 'integer', 'exists:cities,id'],

            'to_country_id' => ['required', 'integer', 'exists:countries,id'],
            'to_state_id' => ['nullable', 'integer', 'exists:states,id'],
            'to_city_id' => ['required', 'integer', 'exists:cities,id'],

            'capacity_weight' => ['nullable', 'numeric', 'min:0'],
            'capacity_volume' => ['nullable', 'numeric', 'min:0'],
            'transport_type_id' => ['required', 'integer', 'exists:transport_types,id'],

            'available_date' => ['required', 'date', 'after_or_equal:today'],

            'has_partial_cargo' => ['nullable', 'boolean'],
            'additional_info' => ['nullable', 'string', 'max:2000'],

            'price' => ['nullable', 'numeric', 'min:0'],
            'currency_id' => ['required_with:price', 'nullable', 'integer', 'exists:currencies,id'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'payment_type' => ['nullable', Rule::in(['cash', 'card', 'transfer'])],
        ];
    }
}
