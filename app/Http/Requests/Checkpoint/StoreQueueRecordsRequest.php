<?php

namespace App\Http\Requests\Checkpoint;

use App\Enums\QueueRecordStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQueueRecordsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'records'                          => ['required', 'array', 'min:1'],
            'records.*.checkpoint_external_id' => ['required_without:records.*.checkpoint', 'nullable', 'string', 'max:50'],
            'records.*.checkpoint'             => ['required_without:records.*.checkpoint_external_id', 'nullable', 'string', 'max:255'],
            'records.*.plate_number'           => ['required', 'string', 'max:20'],
            'records.*.record_date'            => ['required', 'date'],
            'records.*.time_slot_start'        => ['required', 'date_format:H:i'],
            'records.*.time_slot_end'          => ['nullable', 'date_format:H:i'],
            'records.*.status'                 => ['required', Rule::enum(QueueRecordStatus::class)],
            'records.*.scraped_at'             => ['required', 'date'],
        ];
    }
}
