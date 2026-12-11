<?php

namespace App\Http\Requests\Admin\Carrier;

use Illuminate\Foundation\Http\FormRequest;

class RejectCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'validation.carrier.reject.reason.required',
            'reason.string' => 'validation.carrier.reject.reason.string',
            'reason.max' => 'validation.carrier.reject.reason.max',
        ];
    }
}