<?php

namespace App\Http\Requests\Driver\Carrier;

use Illuminate\Foundation\Http\FormRequest;

/** A contact person at one of the carrier's offices (create and edit share the rules). */
class SaveCarrierContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'first_name' => [$required, 'string', 'max:100'],
            'last_name' => [$required, 'string', 'max:100'],
            'title' => ['sometimes', 'nullable', 'string', 'max:100'],
            // A new contact needs a way to reach them; an edit may leave both as they are.
            'phone' => [...($this->isMethod('post') ? ['required_without:email'] : ['sometimes']), 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
