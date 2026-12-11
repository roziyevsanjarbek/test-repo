<?php

namespace App\Domain\Driver\Enums;

/** Vehicle units a repair can touch. */
enum ServiceComponent: string
{
    case ENGINE = 'engine';
    case GEARBOX = 'gearbox';
    case CLUTCH = 'clutch';
    case BRAKES = 'brakes';
    case SUSPENSION = 'suspension';
    case STEERING = 'steering';
    case ELECTRICS = 'electrics';
    case COOLING = 'cooling';
    case FUEL_SYSTEM = 'fuel_system';
    case EXHAUST = 'exhaust';
    case CABIN = 'cabin';
    case BODY = 'body';
    case TRAILER = 'trailer';
    case OTHER = 'other';
}
