<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAxleDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'axle_type' => ['nullable', 'string', 'max:60'],
            'reductor_type' => ['nullable', 'string', 'max:60'],
            'ratio' => ['nullable', 'string', 'max:20'],
            'oil_change_date' => ['nullable', 'date'],
            'was_repaired' => ['nullable', Rule::enum(YesNoUnknown::class)],
            'condition_rating' => ['nullable', Rule::enum(ConditionRating::class)],
            'oil_leak' => ['nullable', 'boolean'],
        ];
    }
}
