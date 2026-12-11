<?php

namespace App\Domain\Driver\Enums;

enum VehicleStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case REPAIR = 'repair';
    case SOLD = 'sold';
}