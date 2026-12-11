<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\SeverityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingDefectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'component' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:300'],
            'severity' => ['required', Rule::enum(SeverityLevel::class)],
        ];
    }
}
