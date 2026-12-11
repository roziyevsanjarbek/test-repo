<?php

namespace App\Http\Requests\Job\Application;

use App\Domain\Job\Enums\InterviewFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduleInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            'at' => ['required', 'date', 'after:now'],
            'format' => ['required', Rule::enum(InterviewFormat::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
