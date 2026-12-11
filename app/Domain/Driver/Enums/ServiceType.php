<?php

namespace App\Domain\Driver\Enums;

enum ServiceType: string
{
    case OIL_CHANGE = 'oil_change';
    case TIRE_CHANGE = 'tire_change';
    case REPAIR = 'repair';
    case INSPECTION = 'inspection';
    case OTHER = 'other';

    /** Jobs that come round again, so the record may say when the next one is due. */
    public function recurs(): bool
    {
        return in_array($this, [self::OIL_CHANGE, self::TIRE_CHANGE, self::INSPECTION], true);
    }
}
