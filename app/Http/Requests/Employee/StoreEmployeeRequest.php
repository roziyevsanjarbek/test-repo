<?php

namespace App\Http\Requests\Employee;

use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vacancy_application_id' => [
                'required',
                'integer',
                'exists:vacancy_applications,id',
            ],

            'position' => [
                'required',
                'string',
                'max:255',
            ],

            'employment_type' => [
                'required',
                'string',
                'max:100',
            ],

            'salary' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'salary_currency' => [
                'nullable',
                'string',
                'size:3',
            ],

            'pay_period' => [
                'nullable',
                'string',
            ],

            'started_at' => [
                'nullable',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'meta' => [
                'nullable',
                'array',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $carrier = auth('carrier')->user();

            if (!$carrier) {
                $validator->errors()->add(
                    'carrier',
                    'Carrier is not authenticated.'
                );

                return;
            }

            $application = VacancyApplication::query()
                ->with('vacancy:id,carrier_id')
                ->find($this->integer('vacancy_application_id'));

            if (!$application) {
                return;
            }

            if (
                !$application->vacancy ||
                $application->vacancy->carrier_id !== $carrier->id
            ) {
                $validator->errors()->add(
                    'vacancy_application_id',
                    'The selected application does not belong to this carrier.'
                );

                return;
            }

            // `interview` is the former `invited`
            if ($application->status !== VacancyApplicationStatus::INTERVIEW) {
                $validator->errors()->add(
                    'vacancy_application_id',
                    'Only an invited application can be hired.'
                );
            }
        });
    }
}