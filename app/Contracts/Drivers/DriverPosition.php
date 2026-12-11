<?php

namespace App\Contracts\Drivers;

use Carbon\CarbonInterface;

/** D8: where a driver last reported being. */
final readonly class DriverPosition
{
    public function __construct(
        public float $latitude,
        public float $longitude,
        public ?CarbonInterface $recordedAt,
    ) {}
}
