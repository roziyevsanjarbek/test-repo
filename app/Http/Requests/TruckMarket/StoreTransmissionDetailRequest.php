<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\TransmissionType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransmissionDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transmission_type' => ['nullable', Rule::enum(TransmissionType::class)],
            'gear_count' => ['nullable', 'integer', 'min:0'],
            'model' => ['nullable', 'string', 'max:100'],
            'was_repaired' => ['nullable', Rule::enum(YesNoUnknown::class)],
            'clutch_replaced' => ['nullable', Rule::enum(YesNoUnknown::class)],
            'clutch_replaced_date' => ['nullable', 'date'],
            'condition_rating' => ['nullable', Rule::enum(ConditionRating::class)],
        ];
    }
}
