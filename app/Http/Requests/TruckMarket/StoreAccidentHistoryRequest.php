<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\SeverityLevel;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccidentHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'had_accident' => ['required', Rule::enum(YesNoUnknown::class)],
            'part_affected' => ['nullable', 'string', 'max:150'],
            'accident_date' => ['nullable', 'date'],
            'severity' => ['nullable', Rule::enum(SeverityLevel::class)],
            'frame_damaged' => ['nullable', 'boolean'],
            'cabin_replaced' => ['nullable', 'boolean'],
            'airbag_deployed' => ['nullable', 'boolean'],
        ];
    }
}
