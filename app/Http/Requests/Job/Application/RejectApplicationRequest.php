<?php

namespace App\Http\Requests\Job\Application;

use Illuminate\Foundation\Http\FormRequest;

class RejectApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            // shown to the driver
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
