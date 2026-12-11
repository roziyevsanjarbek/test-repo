<?php

namespace App\Http\Requests\Driver\Carrier;

use Illuminate\Foundation\Http\FormRequest;

class RegisterCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'state_incorporated' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url'],
            'business_started_at' => ['nullable', 'date', 'before_or_equal:today'],
            'email' => ['required', 'email', 'unique:carriers,email'],
            'username' => ['required', 'string', 'max:255', 'unique:carriers,username'],
            'tin' => ['required', 'unique:carriers,tin'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'array'],
            'location.name' => ['nullable', 'string', 'max:255'],
            'location.address_line1' => ['nullable', 'string', 'max:255'],
            'location.city' => ['nullable', 'string', 'max:255'],
            'location.region' => ['nullable', 'string', 'max:255'],
            'location.phone' => ['nullable', 'string', 'max:30'],
            'privacy_accepted' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required' => 'validation.company_name_required',
            'company_name.string' => 'validation.company_name_string',
            'company_name.max' => 'validation.company_name_max',


            'state_incorporated.string' => 'validation.state_incorporated_string',
            'state_incorporated.max' => 'validation.state_incorporated_max',

            'website.url' => 'validation.website_url',

            'business_started_at.date' => 'validation.business_started_at_date',
            'business_started_at.before_or_equal' => 'validation.business_started_at_before_or_equal',

            'email.required' => 'validation.email_required',
            'email.email' => 'validation.email_invalid',
            'email.unique' => 'validation.email_unique',

            'username.required' => 'validation.username_required',
            'username.string' => 'validation.username_string',
            'username.max' => 'validation.username_max',
            'username.unique' => 'validation.username_unique',

            'tin.required' => 'validation.tin_required',
            'tin.digits' => 'validation.tin_digits',
            'tin.unique' => 'validation.tin_unique',

            'password.required' => 'validation.password_required',
            'password.string' => 'validation.password_string',
            'password.min' => 'validation.password_min',
            'password.confirmed' => 'validation.password_confirmed',

            'privacy_accepted.required' => 'validation.privacy_accepted_required',
            'privacy_accepted.accepted' => 'validation.privacy_accepted_required',
        ];
    }
}
