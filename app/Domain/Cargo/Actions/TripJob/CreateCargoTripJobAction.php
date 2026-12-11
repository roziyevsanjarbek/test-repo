<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Models\Location;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Carrier posts a one-trip job for a trip it found outside the platform:
 * `data['from']`/`data['to']` (Location payloads), `cargo_name`, `weight`,
 * `transport_type_id`, `loading_at`/`unloading_at` describe it.
 */
class CreateCargoTripJobAction
{
    public function __construct(
        private readonly CargoTripJobRepositoryInterface $tripJobs,
    ) {
    }

    public function execute(Carrier $carrier, array $data): CargoTripJob
    {
        if (! empty($data['vehicle_id'])) {
            $ownsVehicle = Vehicle::query()
                ->where('id', $data['vehicle_id'])
                ->where('carrier_id', $carrier->getKey())
                ->exists();

            if (! $ownsVehicle) {
                throw new CargoStateException('That vehicle does not belong to your carrier account.');
            }

            if (Vehicle::query()->whereKey($data['vehicle_id'])->where('status', VehicleStatus::REPAIR)->exists()) {
                throw new CargoStateException('That vehicle is in repair.');
            }
        }

        $status = CargoTripJobStatus::from($data['status'] ?? CargoTripJobStatus::DRAFT->value);

        $attributes = $this->routeAttributes($data);

        return DB::transaction(fn () => $this->tripJobs->create([
            ...$attributes,
            'carrier_id' => $carrier->getKey(),
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'pay_amount' => $data['pay_amount'],
            'pay_currency_id' => $data['pay_currency_id'],
            'advance_amount' => $data['advance_amount'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'status' => $status,
            'published_at' => $status === CargoTripJobStatus::PUBLISHED ? now() : null,
        ]));
    }


    private function routeAttributes(array $data): array
    {
        foreach (['from', 'to', 'cargo_name', 'loading_at'] as $required) {
            if (empty($data[$required])) {
                throw new CargoStateException("A one-trip job requires '{$required}'.");
            }
        }

        $from = Location::create($data['from']);
        $to = Location::create($data['to']);

        return [
            'cargo_name' => $data['cargo_name'],
            'from_location_id' => $from->id,
            'to_location_id' => $to->id,
            'weight' => $data['weight'] ?? null,
            'transport_type_id' => $data['transport_type_id'] ?? null,
            'loading_at' => $data['loading_at'],
            'unloading_at' => $data['unloading_at'] ?? null,
        ];
    }
}
