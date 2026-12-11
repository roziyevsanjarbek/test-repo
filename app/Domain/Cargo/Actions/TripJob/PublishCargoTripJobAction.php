<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Carrier\Models\Carrier;

class PublishCargoTripJobAction
{
    public function execute(CargoTripJob $tripJob, Carrier $carrier): CargoTripJob
    {
        if ((string) $tripJob->carrier_id !== (string) $carrier->getKey()) {
            throw new CargoStateException('This trip job does not belong to your carrier account.');
        }

        if ($tripJob->status !== CargoTripJobStatus::DRAFT) {
            throw new CargoStateException('Only a draft trip job can be published.');
        }

        $tripJob->update([
            'status' => CargoTripJobStatus::PUBLISHED,
            'published_at' => now(),
        ]);

        return $tripJob->fresh();
    }
}
