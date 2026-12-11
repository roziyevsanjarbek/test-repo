<?php

namespace App\Domain\Driver\Enums;

/** Filters usually changed together with the engine oil. */
enum OilFilter: string
{
    case OIL = 'oil';
    case AIR = 'air';
    case FUEL = 'fuel';
    case CABIN = 'cabin';
}
