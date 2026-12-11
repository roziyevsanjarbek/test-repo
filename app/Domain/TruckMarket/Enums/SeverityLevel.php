<?php

namespace App\Domain\TruckMarket\Enums;

enum SeverityLevel: string
{
    case MINOR = 'yengil';
    case MODERATE = 'ortacha';
    case SEVERE = 'jiddiy';

    public function label(): string
    {
        return match ($this) {
            self::MINOR => 'Yengil',
            self::MODERATE => 'O\'rtacha',
            self::SEVERE => 'Jiddiy',
        };
    }
}
