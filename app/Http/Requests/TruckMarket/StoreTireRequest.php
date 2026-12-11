<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\TirePosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'position' => ['required', Rule::enum(TirePosition::class)],
            'brand' => ['nullable', 'string', 'max:60'],
            'size' => ['nullable', 'string', 'max:30'],
            'tread_percent' => ['nullable', 'integer', 'between:0,100'],
            'is_new' => ['nullable', 'boolean'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
