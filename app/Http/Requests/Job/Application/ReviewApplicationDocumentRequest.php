<?php

namespace App\Http\Requests\Job\Application;

use App\Domain\Job\Enums\ApplicationDocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewApplicationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ApplicationDocumentStatus::APPROVED->value, ApplicationDocumentStatus::RETURNED->value])],
            'comment' => ['nullable', 'required_if:status,'.ApplicationDocumentStatus::RETURNED->value, 'string', 'max:1000'],
        ];
    }
}
