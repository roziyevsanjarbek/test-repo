<?php

namespace App\Http\Requests\Driver\Carrier;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarrierProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carrier = $this->user('carrier');

        return [
            'company_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'business_started_at' => [
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],


            'state_incorporated' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'website' => [
                'sometimes',
                'nullable',
                'url',
                'max:255',
            ],



            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('carriers', 'email')
                    ->ignore($carrier?->id),
            ],

            'username' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('carriers', 'username')
                    ->ignore($carrier?->id),
            ],

            'password' => [
                'sometimes',
                'string',
                'min:8',
                'confirmed',
            ],

            'password_confirmation' => [
                'sometimes',
                'string',
            ],

            // A new password or login e-mail is confirmed with the current password.
            'current_password' => [
                Rule::requiredIf(fn () => $this->filled('password')
                    || ($this->filled('email') && strcasecmp((string) $this->input('email'), (string) $carrier?->email) !== 0)),
                'nullable',
                'string',
                'current_password:carrier',
            ],

            'remove_logo' => [
                'sometimes',
                'boolean',
            ],
            'logo' => [
                'sometimes',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120', // 5 MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'password.min' => 'validation.carrier.password.min',
            'password.confirmed' => 'validation.carrier.password.confirmed',
            'company_name.string' => 'validation.carrier.company_name.string',
            'company_name.max' => 'validation.carrier.company_name.max',


            'state_incorporated.string' => 'validation.carrier.state_incorporated.string',
            'state_incorporated.max' => 'validation.carrier.state_incorporated.max',

            'website.url' => 'validation.carrier.website.url',
            'website.max' => 'validation.carrier.website.max',


            'email.email' => 'validation.carrier.email.email',
            'email.unique' => 'validation.carrier.email.unique',

            'username.string' => 'validation.carrier.username.string',
            'username.unique' => 'validation.carrier.username.unique',

            'current_password.required' => 'validation.carrier.current_password.required',
            'current_password.current_password' => 'validation.carrier.current_password.wrong',
            'business_started_at.before_or_equal' => 'validation.carrier.business_started_at.future',

        ];
    }
}
