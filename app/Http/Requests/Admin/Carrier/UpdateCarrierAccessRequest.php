<?php

namespace App\Http\Requests\Admin\Carrier;

use App\Domain\Carrier\Access\CarrierFeature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCarrierAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // null = follow the default package
            'package_id' => ['nullable', 'integer', 'exists:carrier_packages,id'],
            // {"chat": false, "truck_market": true}
            'feature_overrides' => ['present', 'array'],
            'feature_overrides.*' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $unknown = array_diff(array_keys((array) $this->input('feature_overrides', [])), CarrierFeature::values());
                if ($unknown !== []) {
                    $validator->errors()->add('feature_overrides', 'carrier_packages.validation.unknown_feature');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'package_id.exists' => 'carrier_packages.validation.package_missing',
        ];
    }
}
