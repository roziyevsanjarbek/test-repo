<?php

namespace App\Http\Requests\Api\Carrier\Cargo;

use Illuminate\Foundation\Http\FormRequest;

class RejectCargoTripApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
