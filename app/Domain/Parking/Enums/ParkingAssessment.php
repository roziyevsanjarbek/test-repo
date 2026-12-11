<?php

namespace App\Domain\Parking\Enums;

/** Who rated the parking's security and comfort levels. */
enum ParkingAssessment: string
{
    case SELF_ASSESSED = 'self_assessed';
    case CERTIFIED = 'certified';
}
