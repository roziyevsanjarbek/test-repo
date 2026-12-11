<?php

namespace App\Http\Requests\Api\Carrier\Cargo;

use App\Domain\Cargo\Enums\CargoTripJobStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCargoTripJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cargo_name' => ['required', 'string', 'max:255'],
            'from' => ['required', 'array'],
            'from.country_id' => ['required_with:from', 'integer', 'exists:countries,id'],
            'from.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'from.city_id' => ['required_with:from', 'integer', 'exists:cities,id'],
            'from.address' => ['nullable', 'string', 'max:500'],
            'from.latitude' => ['required_with:from', 'numeric', 'between:-90,90'],
            'from.longitude' => ['required_with:from', 'numeric', 'between:-180,180'],
            'to' => ['required', 'array'],
            'to.country_id' => ['required_with:to', 'integer', 'exists:countries,id'],
            'to.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'to.city_id' => ['required_with:to', 'integer', 'exists:cities,id'],
            'to.address' => ['nullable', 'string', 'max:500'],
            'to.latitude' => ['required_with:to', 'numeric', 'between:-90,90'],
            'to.longitude' => ['required_with:to', 'numeric', 'between:-180,180'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'transport_type_id' => ['nullable', 'integer', 'exists:transport_types,id'],
            'loading_at' => ['required', 'date'],
            'unloading_at' => ['nullable', 'date', 'after_or_equal:loading_at'],

            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'pay_amount' => ['required', 'numeric', 'min:0.01'],
            'pay_currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'lte:pay_amount'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:2000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'status' => ['nullable', Rule::in([CargoTripJobStatus::DRAFT->value, CargoTripJobStatus::PUBLISHED->value])],
        ];
    }
}
