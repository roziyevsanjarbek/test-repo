<?php

namespace App\Http\Requests\Admin\Carrier;

use Illuminate\Foundation\Http\FormRequest;

class IndexCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:all,pending,approved,rejected'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'validation.carrier.index.status.in',

            'search.string' => 'validation.carrier.index.search.string',
            'search.max' => 'validation.carrier.index.search.max',

            'per_page.integer' => 'validation.carrier.index.per_page.integer',
            'per_page.min' => 'validation.carrier.index.per_page.min',
            'per_page.max' => 'validation.carrier.index.per_page.max',
        ];
    }
}