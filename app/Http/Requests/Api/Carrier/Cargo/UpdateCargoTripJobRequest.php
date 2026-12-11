<?php

namespace App\Http\Requests\Api\Carrier\Cargo;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCargoTripJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'pay_amount' => ['sometimes', 'numeric', 'min:0.01'],
            'pay_currency_id' => ['sometimes', 'integer', 'exists:currencies,id'],
            'advance_amount' => [
                'nullable',
                'numeric',
                'min:0',
                // Compared with the new pay if it is sent, otherwise with the stored one.
                function ($attribute, $value, $fail) {
                    $job = \App\Domain\Cargo\Models\CargoTripJob::query()->find($this->route('tripJobId'));
                    $pay = $this->input('pay_amount', $job?->pay_amount);
                    if ($value !== null && $pay !== null && (float) $value > (float) $pay) {
                        $fail('validation.lte.numeric');
                    }
                },
            ],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:2000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
