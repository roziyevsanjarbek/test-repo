<?php

namespace App\Http\Requests\Job;

use App\Domain\Job\Enums\ApplicationDocumentType;
use App\Domain\Job\Enums\LicenseCategory;
use App\Domain\Job\Enums\VacancyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVacancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],

            'employment_type' => ['sometimes', 'nullable', 'string', 'max:50'],

            'salary_from' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'salary_to' => ['sometimes', 'nullable', 'integer', 'gte:salary_from'],
            'salary_currency' => ['sometimes', 'nullable', 'string', 'max:10'],

            'requirements' => ['sometimes', 'nullable', 'array'],
            'requirements.*' => ['string'],

            'responsibilities' => ['sometimes', 'nullable', 'array'],
            'responsibilities.*' => ['string'],

            'status' => ['sometimes', 'nullable', Rule::enum(VacancyStatus::class)],

            'expires_at' => ['sometimes', 'nullable', 'date'],

            // hiring requirements and pipeline
            'license_categories' => ['sometimes', 'nullable', 'array'],
            'license_categories.*' => ['distinct', Rule::enum(LicenseCategory::class)],
            'min_experience_years' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50'],
            'required_documents' => ['sometimes', 'nullable', 'array'],
            'required_documents.*' => ['distinct', Rule::enum(ApplicationDocumentType::class)],
            'has_trial' => ['sometimes', 'boolean'],

            // provinces the vacancy hires in (`states`)
            'state_ids' => ['sometimes', 'nullable', 'array', 'max:20'],
            'state_ids.*' => ['integer', 'distinct', 'exists:states,id'],
        ];
    }
}