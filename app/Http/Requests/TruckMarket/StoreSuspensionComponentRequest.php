<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\SuspensionComponentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuspensionComponentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'component_type' => ['required', Rule::enum(SuspensionComponentType::class)],
            'condition_rating' => ['required', Rule::enum(ConditionRating::class)],
        ];
    }
}
