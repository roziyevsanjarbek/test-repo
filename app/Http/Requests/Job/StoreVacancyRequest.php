<?php

namespace App\Http\Requests\Job;

use App\Domain\Job\Enums\ApplicationDocumentType;
use App\Domain\Job\Enums\LicenseCategory;
use App\Domain\Job\Enums\VacancyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVacancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],

            'employment_type' => ['nullable', 'string', 'max:50'],

            'salary_from' => ['nullable', 'integer', 'min:0'],
            'salary_to' => ['nullable', 'integer', 'gte:salary_from'],
            'salary_currency' => ['nullable', 'string', 'max:10'],

            'requirements' => ['nullable', 'array'],
            'requirements.*' => ['string'],

            'responsibilities' => ['nullable', 'array'],
            'responsibilities.*' => ['string'],

            'status' => ['nullable', Rule::enum(VacancyStatus::class)],

            'expires_at' => ['nullable', 'date'],

            // hiring requirements and pipeline
            'license_categories' => ['nullable', 'array'],
            'license_categories.*' => ['distinct', Rule::enum(LicenseCategory::class)],
            'min_experience_years' => ['nullable', 'integer', 'min:0', 'max:50'],
            'required_documents' => ['nullable', 'array'],
            'required_documents.*' => ['distinct', Rule::enum(ApplicationDocumentType::class)],
            'has_trial' => ['boolean'],

            // provinces the vacancy hires in (`states`)
            'state_ids' => ['nullable', 'array', 'max:20'],
            'state_ids.*' => ['integer', 'distinct', 'exists:states,id'],
        ];
    }
}