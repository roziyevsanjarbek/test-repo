<?php
// app/Http/Requests/Transport/UpdateTransportOfferRequest.php

namespace App\Http\Requests\LogiHub\Transport;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransportOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'from_state_id' => ['nullable', 'integer', 'exists:states,id'],
            'from_city_id' => ['sometimes', 'integer', 'exists:cities,id'],

            'to_country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'to_state_id' => ['nullable', 'integer', 'exists:states,id'],
            'to_city_id' => ['sometimes', 'integer', 'exists:cities,id'],

            'capacity_weight' => ['nullable', 'numeric', 'min:0'],
            'capacity_volume' => ['nullable', 'numeric', 'min:0'],
            'transport_type_id' => ['sometimes', 'required', 'integer', 'exists:transport_types,id'],

            'available_date' => ['sometimes', 'date'],

            'has_partial_cargo' => ['nullable', 'boolean'],
            'additional_info' => ['nullable', 'string', 'max:2000'],

            'price' => ['nullable', 'numeric', 'min:0'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'advance_amount' => [
                'nullable',
                'numeric',
                'min:0',
                // Against the new price if sent, otherwise the stored one.
                function ($attribute, $value, $fail) {
                    $offer = \App\Models\TransportOffer::query()->find($this->route('transport_offer'));
                    $price = $this->input('price', $offer?->price);
                    if ($value !== null && $price !== null && (float) $value > (float) $price) {
                        $fail('validation.lte.numeric');
                    }
                },
            ],
            'payment_type' => ['nullable', Rule::in(['cash', 'card', 'transfer'])],
        ];
    }
}
