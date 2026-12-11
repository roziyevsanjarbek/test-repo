<?php

namespace App\Http\Requests\Job\Application;

use App\Domain\Employee\Enums\PayPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('carrier')->check();
    }

    public function rules(): array
    {
        return [
            'salary' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'currency' => ['required', 'string', 'size:3'],
            // the employee's pay period once the offer is accepted
            'pay_period' => ['required', Rule::enum(PayPeriod::class)],
            'start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
