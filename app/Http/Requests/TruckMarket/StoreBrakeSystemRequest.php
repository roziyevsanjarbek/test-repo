<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\ConditionRating;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBrakeSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'has_abs' => ['nullable', 'boolean'],
            'has_ebs' => ['nullable', 'boolean'],
            'compressor_status' => ['nullable', Rule::enum(ConditionRating::class)],
            'air_system_status' => ['nullable', Rule::enum(ConditionRating::class)],
            'air_leak' => ['nullable', 'boolean'],
            'pads_status' => ['nullable', Rule::enum(ConditionRating::class)],
            'discs_or_drums_status' => ['nullable', Rule::enum(ConditionRating::class)],
            'overall_condition' => ['nullable', Rule::enum(ConditionRating::class)],
        ];
    }
}
