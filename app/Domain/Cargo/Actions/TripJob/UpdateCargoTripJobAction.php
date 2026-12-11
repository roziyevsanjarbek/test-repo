<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;

/**
 * Editing the posting's own terms (pay, requirements, deadline, vehicle) —
 * never the cargo/route data it deliberately doesn't own. Only while the
 * job hasn't been fulfilled or withdrawn yet: once a Driver is accepted
 * (closed) or the Carrier cancels it, its terms are frozen history.
 */
class UpdateCargoTripJobAction
{
    public function execute(CargoTripJob $tripJob, Carrier $carrier, array $data): CargoTripJob
    {
        if ((string) $tripJob->carrier_id !== (string) $carrier->getKey()) {
            throw new CargoStateException('This trip job does not belong to your carrier account.');
        }

        if (! in_array($tripJob->status->value, ['draft', 'published'], true)) {
            throw new CargoStateException('Only a draft or published trip job can be edited.');
        }

        if (array_key_exists('vehicle_id', $data) && $data['vehicle_id'] !== null) {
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

        $tripJob->fill(array_intersect_key($data, array_flip([
            'vehicle_id', 'pay_amount', 'pay_currency_id', 'advance_amount',
            'payment_terms', 'requirements', 'expires_at',
        ])));

        $tripJob->save();

        return $tripJob->fresh();
    }
}
