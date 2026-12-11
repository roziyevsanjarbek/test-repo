<?php

namespace App\Http\Requests\Employee;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Enums\PayPeriod;
use App\Domain\Employee\Enums\TerminationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'salary_currency' => $this->filled('salary_currency')
                ? strtoupper($this->input('salary_currency'))
                : $this->input('salary_currency'),
        ]);
    }

    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            /*
             * Employee number
             */
            'employee_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',

                Rule::unique('employees', 'employee_number')
                    ->where(
                        fn ($query) => $query->where(
                            'carrier_id',
                            $employee->carrier_id
                        )
                    )
                    ->ignore($employee->id),
            ],

            /*
             * Position
             */
            'position' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            /*
             * Employment
             */
            'employment_type' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],
            'status' => [
    'sometimes',
    'required',
    Rule::enum(EmployeeStatus::class),
],

            /*
             * Salary
             */
            'salary' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
            ],

            'salary_currency' => [
                'sometimes',
                'nullable',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
            ],

            'pay_period' => [
                'sometimes',
                'nullable',
                Rule::enum(PayPeriod::class),
            ],

            /*
             * Dates
             */
            'started_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'ended_at' => [
                'sometimes',
                'nullable',
                'date',
                function ($attribute, $value, $fail) use ($employee) {
                    $startedAt = $this->input(
                        'started_at',
                        $employee->started_at?->format('Y-m-d')
                    );

                    if (
                        $value !== null &&
                        $startedAt !== null &&
                        $value < $startedAt
                    ) {
                        $fail(
                            'The ended at date must be after or equal to the started at date.'
                        );
                    }
                },
            ],

            /*
             * Termination
             */
            'termination_type' => [
                'sometimes',
                'nullable',
                Rule::enum(TerminationType::class),
            ],

            'termination_reason' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],

            /*
             * Notes / Meta
             */
            'notes' => [
                'sometimes',
                'nullable',
                'string',
                'max:10000',
            ],

            'meta' => [
                'sometimes',
                'nullable',
                'array',
            ],
        ];
    }
}