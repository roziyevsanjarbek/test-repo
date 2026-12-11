<?php

namespace App\Contracts\Drivers;

/** D4: the driver found or created by phone number, and whether it was created now. */
final readonly class DriverRegistration
{
    public function __construct(
        public DriverSnapshot $driver,
        public bool $created,
    ) {}
}
