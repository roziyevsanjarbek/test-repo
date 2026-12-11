<?php

namespace App\Http\Requests\LogiHub\Transport;

use Illuminate\Foundation\Http\FormRequest;

class ContactTransportOfferRequest extends FormRequest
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
