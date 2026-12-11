<?php

namespace App\Http\Requests\LogiHub\Transport;

use Illuminate\Foundation\Http\FormRequest;

class RejectTransportOfferRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
