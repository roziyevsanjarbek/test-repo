<?php

namespace App\Domain\Cargo\Actions\Tracking;

use App\Contracts\Drivers\DriverDirectory;
use App\Contracts\Drivers\DriverPosition;
use App\Domain\Carrier\Drivers\DriverProfile;

/**
 * The driver reports a position during a trip. Positions belong to IziDriver
 * (one feed per driver, the same one `/track-location` writes), so it goes
 * through DriverDirectory (internal API D11).
 */
class UpdateDriverLocationAction
{
    public function __construct(private readonly DriverDirectory $drivers) {}

    public function execute(DriverProfile $driver, float $latitude, float $longitude): DriverPosition
    {
        return $this->drivers->recordPosition((int) $driver->id, $latitude, $longitude);
    }
}
