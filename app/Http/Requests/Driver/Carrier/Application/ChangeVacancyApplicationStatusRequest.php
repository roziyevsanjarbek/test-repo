<?php

namespace App\Http\Requests\Driver\Carrier\Application;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeVacancyApplicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['interview', 'invited', 'rejected'])],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.max' => 'The rejection reason may not exceed 1000 characters.',
        ];
    }
}
