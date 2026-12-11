<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\MileageStatus;
use App\Domain\TruckMarket\Enums\PriceType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH for already-created listing's core fields (docs/architecture/
 * truck-marketplace.md §6.2). Status transitions (publish/sold/archive) are
 * NOT handled here — they go through their own dedicated endpoints/actions.
 */
class UpdateTruckListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transport_type_id' => ['sometimes', 'integer', 'exists:transport_types,id'],
            'year_manufactured' => ['sometimes', 'integer', 'between:1970,2100'],
            'year_commissioned' => ['sometimes', 'nullable', 'integer', 'between:1970,2100'],
            'vin' => ['sometimes', 'nullable', 'string', 'max:17'],

            'country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'state_id' => ['sometimes', 'nullable', 'integer', 'exists:states,id'],
            'city_id' => ['sometimes', 'integer', 'exists:cities,id'],

            'brand' => ['sometimes', 'string', 'max:60'],
            'model' => ['sometimes', 'string', 'max:100'],
            'plate_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'plate_hidden' => ['sometimes', 'boolean'],

            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency_id' => ['sometimes', 'integer', 'exists:currencies,id'],
            'price_type' => ['sometimes', Rule::enum(PriceType::class)],
            'barter_allowed' => ['sometimes', 'boolean'],
            'credit_allowed' => ['sometimes', 'boolean'],
            'installment_allowed' => ['sometimes', 'boolean'],
            'contact_phone' => ['sometimes', 'string', 'max:20'],

            'mileage_km' => ['sometimes', 'integer', 'min:0'],
            'mileage_status' => ['sometimes', Rule::enum(MileageStatus::class)],
            'mileage_at_last_service' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'service_history_exists' => ['sometimes', Rule::enum(YesNoUnknown::class)],

            'engine_condition_quick' => ['sometimes', 'nullable', Rule::enum(ConditionRating::class)],
            'transmission_condition_quick' => ['sometimes', 'nullable', Rule::enum(ConditionRating::class)],
            'tires_condition_quick' => ['sometimes', 'nullable', Rule::enum(ConditionRating::class)],
            'had_accident_quick' => ['sometimes', Rule::enum(YesNoUnknown::class)],
        ];
    }
}
