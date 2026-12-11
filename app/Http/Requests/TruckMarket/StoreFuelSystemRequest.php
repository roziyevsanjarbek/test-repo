<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\FuelType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFuelSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fuel_type' => ['nullable', Rule::enum(FuelType::class)],
            'tank_capacity_l' => ['nullable', 'integer', 'min:0'],
            'adblue_present' => ['nullable', 'boolean'],
            'adblue_system_original' => ['nullable', 'boolean'],
            'dpf_original' => ['nullable', 'boolean'],
            'dpf_serviced_or_replaced' => ['nullable', 'boolean'],
        ];
    }
}
