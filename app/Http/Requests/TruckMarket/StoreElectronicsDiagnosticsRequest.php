<?php

namespace App\Http\Requests\TruckMarket;

use Illuminate\Foundation\Http\FormRequest;

class StoreElectronicsDiagnosticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_engine_on' => ['nullable', 'boolean'],
            'abs_fault' => ['nullable', 'boolean'],
            'ebs_fault' => ['nullable', 'boolean'],
            'adblue_fault' => ['nullable', 'boolean'],
            'dpf_fault' => ['nullable', 'boolean'],
            'scr_fault' => ['nullable', 'boolean'],
            'retarder_fault' => ['nullable', 'boolean'],
            'other_faults_note' => ['nullable', 'string'],
            'diagnostics_done' => ['nullable', 'boolean'],
            'diagnostics_date' => ['nullable', 'date'],
            'diagnostics_service_name' => ['nullable', 'string', 'max:150'],
            'fault_codes_note' => ['nullable', 'string'],
        ];
    }
}
