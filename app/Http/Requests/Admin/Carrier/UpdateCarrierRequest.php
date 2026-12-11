<?php

namespace App\Http\Requests\Admin\Carrier;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');

        return [
            'company_name' => ['sometimes', 'string', 'max:255'],
            'tin' => [
                'sometimes',
                'digits:9',
                Rule::unique('carriers', 'tin')->ignore($carrier?->id),
            ],
            'state_incorporated' => ['sometimes', 'nullable', 'string', 'max:255'],
            'website' => ['sometimes', 'nullable', 'url', 'max:255'],
            'business_started_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],

            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('carriers', 'email')->ignore($carrier?->id),
            ],

            'username' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('carriers', 'username')->ignore($carrier?->id),
            ],


            'password' => ['sometimes', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['sometimes', 'string'],

            'logo' => ['sometimes', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'tin.digits' => 'validation.carrier.tin.digits',
            'tin.unique' => 'validation.carrier.tin.unique',

            'business_started_at.date' => 'validation.carrier.business_started_at.date',
            'business_started_at.before_or_equal' => 'validation.carrier.business_started_at.before_or_equal',

            'email.email' => 'validation.carrier.email.email',
            'email.unique' => 'validation.carrier.email.unique',

            'username.string' => 'validation.carrier.username.string',
            'username.unique' => 'validation.carrier.username.unique',

            'password.min' => 'validation.carrier.password.min',
            'password.confirmed' => 'validation.carrier.password.confirmed',

            'logo.file' => 'validation.carrier.logo.file',
            'logo.image' => 'validation.carrier.logo.image',
            'logo.mimes' => 'validation.carrier.logo.mimes',
            'logo.max' => 'validation.carrier.logo.max',
        ];
    }
}