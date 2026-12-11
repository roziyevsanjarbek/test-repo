<?php

namespace App\Http\Requests\Employee;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Enums\PayPeriod;
use App\Domain\Employee\Enums\TerminationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            /*
             * Relations
             */
            'driver_id' => [
                'nullable',
                'integer',
                'exists:drivers,id',
            ],

            'vacancy_id' => [
                'nullable',
                'integer',
                'exists:vacancies,id',
            ],

            'vacancy_application_id' => [
                'nullable',
                'integer',
                'exists:vacancy_applications,id',
            ],

            /*
             * Employee
             */
            'employee_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'position' => [
                'nullable',
                'string',
                'max:255',
            ],

            'source' => [
                'nullable',
                'string',
                'max:100',
            ],

            'employment_type' => [
                'nullable',
                'string',
                'max:100',
            ],

            /*
             * Enums
             */
            'status' => [
                'nullable',
                Rule::enum(EmployeeStatus::class),
            ],

            'pay_period' => [
                'nullable',
                Rule::enum(PayPeriod::class),
            ],

            'termination_type' => [
                'nullable',
                Rule::enum(TerminationType::class),
            ],

            /*
             * Salary
             */
            'salary_currency' => [
                'nullable',
                'string',
                'size:3',
            ],

            'salary_from' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'salary_to' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:salary_from',
            ],

            /*
             * Started date
             */
            'started_from' => [
                'nullable',
                'date',
            ],

            'started_to' => [
                'nullable',
                'date',
                'after_or_equal:started_from',
            ],

            /*
             * Ended date
             */
            'ended_from' => [
                'nullable',
                'date',
            ],

            'ended_to' => [
                'nullable',
                'date',
                'after_or_equal:ended_from',
            ],

            /*
             * Global search
             */
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            /*
             * Sorting
             */
            'sort' => [
                'nullable',
                Rule::in([
                    'id',
                    'employee_number',
                    'position',
                    'salary',
                    'status',
                    'started_at',
                    'ended_at',
                    'created_at',
                    'updated_at',
                ]),
            ],

            'direction' => [
                'nullable',
                Rule::in([
                    'asc',
                    'desc',
                ]),
            ],

            /*
             * Pagination
             */
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}