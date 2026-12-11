<?php

namespace App\Http\Requests\Carrier\VehicleService;

use App\Domain\Driver\Enums\ServiceType;
use App\Domain\Driver\Models\VehicleServiceRecord;

/**
 * Replaces a record with the same rules as creating one (send the whole
 * record, items included). The type is fixed: it comes from the record and
 * a different one is rejected. Files have their own endpoints.
 */
class UpdateVehicleServiceRecordRequest extends StoreVehicleServiceRecordRequest
{
    private ?VehicleServiceRecord $record = null;

    /** The carrier's own record; anyone else's is a 404. */
    public function record(): VehicleServiceRecord
    {
        return $this->record ??= VehicleServiceRecord::query()
            ->where('carrier_id', $this->user('carrier')->getKey())
            ->findOrFail($this->route('record'));
    }

    protected function serviceType(): ?ServiceType
    {
        return $this->record()->type;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['type' => $this->input('type', $this->record()->type->value)]);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['type'][] = 'in:'.$this->record()->type->value;
        $rules['files'] = ['prohibited'];
        unset($rules['files.*']);

        return $rules;
    }
}
