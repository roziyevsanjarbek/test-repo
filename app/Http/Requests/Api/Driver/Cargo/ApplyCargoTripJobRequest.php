<?php

namespace App\Http\Requests\Api\Driver\Cargo;

use Illuminate\Foundation\Http\FormRequest;

class ApplyCargoTripJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
