<?php

namespace App\Http\Requests\Job\Application;

use App\Domain\Job\Enums\VacancyApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Plain stage moves. Interview, offer and rejection carry their own data and
 * have their own endpoints; hiring and withdrawing belong to the driver.
 */
class MoveApplicationRequest extends FormRequest
{
    public const STATUSES = [
        VacancyApplicationStatus::SCREENING,
        VacancyApplicationStatus::DOCUMENTS,
        VacancyApplicationStatus::TRIAL,
        VacancyApplicationStatus::RESERVE,
    ];

    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_map(fn ($status) => $status->value, self::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
