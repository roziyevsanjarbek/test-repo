<?php

namespace App\Http\Requests\Job\Application;

use App\Domain\Job\Enums\ApplicationDocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RequestApplicationDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['distinct', Rule::enum(ApplicationDocumentType::class)],
        ];
    }
}
