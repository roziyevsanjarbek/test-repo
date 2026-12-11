<?php

namespace App\Http\Requests\Driver\Carrier;

use Illuminate\Foundation\Http\FormRequest;

class LoginCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->email
                ? strtolower(trim($this->email))
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'validation.email_required',
            'email.email' => 'validation.email_invalid',

            'password.required' => 'validation.password_required',
            'password.min' => 'validation.password_min',
        ];
    }
}
