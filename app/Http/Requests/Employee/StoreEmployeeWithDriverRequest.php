<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeWithDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            /*
             * Driver
             */
            'phone_number' => [
                'required',
                'string',
                'max:50',
            ],

            'number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'fio' => [
                'required',
                'string',
                'max:255',
            ],

            'telegram_chat_id' => [
                'nullable',
                'string',
                'max:100',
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
}