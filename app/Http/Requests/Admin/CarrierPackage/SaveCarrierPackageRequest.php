<?php

namespace App\Http\Requests\Admin\CarrierPackage;

use App\Domain\Carrier\Access\CarrierFeature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCarrierPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'features' => ['present', 'array'],
            'features.*' => ['string', Rule::in(CarrierFeature::values())],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'carrier_packages.validation.name_required',
            'name.max' => 'carrier_packages.validation.name_max',
            'description.max' => 'carrier_packages.validation.description_max',
            'features.*.in' => 'carrier_packages.validation.unknown_feature',
        ];
    }
}
