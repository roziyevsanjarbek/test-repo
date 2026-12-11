<?php

namespace App\Domain\TruckMarket\Enums;

enum MileageStatus: string
{
    case ORIGINAL = 'original';
    case UNKNOWN = 'aniqlanmagan';
    case ROLLED_BACK = 'ozgartirilgan';
    case DOCUMENT_CONFIRMED = 'hujjat_bilan_tasdiqlangan';

    public function label(): string
    {
        return match ($this) {
            self::ORIGINAL => 'Original',
            self::UNKNOWN => 'Aniqlanmagan',
            self::ROLLED_BACK => 'O\'zgartirilgan',
            self::DOCUMENT_CONFIRMED => 'Hujjat bilan tasdiqlangan',
        };
    }
}
