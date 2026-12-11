<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\FuelType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEngineDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'volume_l' => ['nullable', 'numeric', 'between:0,99.9'],
            'engine_code' => ['nullable', 'string', 'max:50'],
            'horsepower' => ['nullable', 'integer', 'min:0'],
            'fuel_type' => ['nullable', Rule::enum(FuelType::class)],
            'euro_standard' => ['nullable', 'string', 'max:10'],
            'engine_mileage_km' => ['nullable', 'integer', 'min:0'],
            'capital_repair_done' => ['nullable', Rule::enum(YesNoUnknown::class)],
            'capital_repair_km' => ['nullable', 'integer', 'min:0'],
            'capital_repair_date' => ['nullable', 'date'],
            'turbo_status' => ['nullable', Rule::enum(ConditionRating::class)],
            'oil_consumption_note' => ['nullable', 'string', 'max:200'],
            'oil_change_mileage' => ['nullable', 'integer', 'min:0'],
            'oil_change_date' => ['nullable', 'date'],
            'condition_rating' => ['nullable', Rule::enum(ConditionRating::class)],
            'notes' => ['nullable', 'string'],
        ];
    }
}
