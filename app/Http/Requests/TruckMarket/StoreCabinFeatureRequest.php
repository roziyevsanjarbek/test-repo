<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCabinFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'air_conditioner' => ['nullable', 'boolean'],
            'autonomous_heater' => ['nullable', 'boolean'],
            'heater' => ['nullable', 'boolean'],
            'fridge' => ['nullable', 'boolean'],
            'cruise_control' => ['nullable', 'boolean'],
            'power_windows' => ['nullable', 'boolean'],
            'power_seat' => ['nullable', 'boolean'],
            'multifunction_wheel' => ['nullable', 'boolean'],
            'multimedia' => ['nullable', 'boolean'],
            'sleeping_berth' => ['nullable', 'boolean'],
            'condition_rating' => ['nullable', Rule::enum(ConditionRating::class)],
        ];
    }
}
