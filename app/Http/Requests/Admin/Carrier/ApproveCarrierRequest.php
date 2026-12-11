<?php

namespace App\Http\Requests\Admin\Carrier;

use Illuminate\Foundation\Http\FormRequest;

class ApproveCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}