<?php

namespace App\Http\Requests\Carrier\VehicleService;

use App\Domain\Driver\Enums\OilFilter;
use App\Domain\Driver\Enums\ServiceAction;
use App\Domain\Driver\Enums\ServiceComponent;
use App\Domain\Driver\Enums\ServiceType;
use App\Domain\Driver\Enums\TirePlace;
use App\Domain\Driver\Enums\TireSide;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A service record. Which fields apply depends on `type`:
 * - repair: `completed_at` (empty = still in the workshop) and `items` = repaired units, at least one;
 * - tire_change: `items` = wheels that got a tire, at least one;
 * - oil_change: `details` {oil_brand, viscosity, liters, filters[]};
 * - oil, tires, inspection: `next_due_km` / `next_due_date`.
 * Fields that don't fit the type are rejected rather than silently kept.
 */
class StoreVehicleServiceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function serviceType(): ?ServiceType
    {
        return ServiceType::tryFrom((string) $this->input('type'));
    }

    public function rules(): array
    {
        $type = $this->serviceType();
        $isRepair = $type === ServiceType::REPAIR;
        $isTires = $type === ServiceType::TIRE_CHANGE;
        $isOil = $type === ServiceType::OIL_CHANGE;
        $recurs = $type?->recurs() ?? false;

        return [
            'type' => ['required', Rule::enum(ServiceType::class)],
            'performed_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'completed_at' => [$isRepair ? 'nullable' : 'prohibited', 'date_format:Y-m-d', 'after_or_equal:performed_at', 'before_or_equal:today'],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'service_place' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'currency_id' => ['nullable', 'required_with:cost', 'integer', 'exists:currencies,id'],
            'next_due_km' => [$recurs ? 'nullable' : 'prohibited', 'integer', 'max:9999999', ...($this->filled('mileage_km') ? ['gt:mileage_km'] : ['min:1'])],
            'next_due_date' => [$recurs ? 'nullable' : 'prohibited', 'date_format:Y-m-d', 'after:performed_at'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'details' => [$isOil ? 'nullable' : 'prohibited', 'array'],
            'details.oil_brand' => ['nullable', 'string', 'max:60'],
            'details.viscosity' => ['nullable', 'string', 'max:20'],
            'details.liters' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'details.filters' => ['nullable', 'array'],
            'details.filters.*' => ['distinct', Rule::enum(OilFilter::class)],

            'items' => [$isRepair || $isTires ? 'required' : 'prohibited', 'array', 'min:1', 'max:40'],
            ...($isRepair ? [
                'items.*.component' => ['required', Rule::enum(ServiceComponent::class)],
                'items.*.action' => ['required', Rule::enum(ServiceAction::class)],
                'items.*.part_name' => ['nullable', 'string', 'max:150'],
                'items.*.cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            ] : []),
            ...($isTires ? [
                'items.*.side' => ['required', Rule::enum(TireSide::class)],
                'items.*.axle' => ['nullable', 'required_unless:items.*.side,spare', 'prohibited_if:items.*.side,spare', 'integer', 'min:1', 'max:8'],
                'items.*.place' => ['nullable', 'prohibited_if:items.*.side,spare', Rule::enum(TirePlace::class)],
                'items.*.tire_brand' => ['nullable', 'string', 'max:60'],
                'items.*.tire_size' => ['nullable', 'string', 'max:30'],
                'items.*.is_new' => ['nullable', 'boolean'],
            ] : []),

            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
        ];
    }

    /** The same wheel can't get two tires in one record. */
    public function after(): array
    {
        return [function ($validator) {
            if ($this->serviceType() !== ServiceType::TIRE_CHANGE || ! is_array($this->input('items'))) {
                return;
            }
            $seen = [];
            foreach ($this->input('items') as $i => $item) {
                $key = ($item['side'] ?? '').'|'.($item['axle'] ?? '').'|'.($item['place'] ?? '');
                if (isset($seen[$key])) {
                    $validator->errors()->add("items.$i.side", __('validation.distinct', ['attribute' => "items.$i.side"]));
                }
                $seen[$key] = true;
            }
        }];
    }
}
