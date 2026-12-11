<?php

namespace App\Domain\Driver\Enums;

enum VehicleRentalStatus: string
{
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
}