<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\MileageStatus;
use App\Domain\TruckMarket\Enums\PriceType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Tezkor e'lon" — only the mandatory truck_listings fields. See
 * docs/architecture/truck-marketplace.md §6.1.
 */
class StoreTruckListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transport_type_id' => ['required', 'integer', 'exists:transport_types,id'],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:100'],
            'year_manufactured' => ['required', 'integer', 'between:1970,2100'],
            'year_commissioned' => ['nullable', 'integer', 'between:1970,2100'],
            'vin' => ['nullable', 'string', 'max:17'],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'plate_hidden' => ['nullable', 'boolean'],

            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],

            'price' => ['required', 'numeric', 'min:0'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'price_type' => ['nullable', Rule::enum(PriceType::class)],
            'barter_allowed' => ['nullable', 'boolean'],
            'credit_allowed' => ['nullable', 'boolean'],
            'installment_allowed' => ['nullable', 'boolean'],
            'contact_phone' => ['required', 'string', 'max:20'],

            'mileage_km' => ['required', 'integer', 'min:0'],
            'mileage_status' => ['nullable', Rule::enum(MileageStatus::class)],
            'mileage_at_last_service' => ['nullable', 'integer', 'min:0'],
            'service_history_exists' => ['nullable', Rule::enum(YesNoUnknown::class)],

            'engine_condition_quick' => ['nullable', Rule::enum(ConditionRating::class)],
            'transmission_condition_quick' => ['nullable', Rule::enum(ConditionRating::class)],
            'tires_condition_quick' => ['nullable', Rule::enum(ConditionRating::class)],
            'had_accident_quick' => ['nullable', Rule::enum(YesNoUnknown::class)],
        ];
    }
}
