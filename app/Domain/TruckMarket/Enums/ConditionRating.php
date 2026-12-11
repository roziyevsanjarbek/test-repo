<?php

namespace App\Domain\TruckMarket\Enums;

enum ConditionRating: string
{
    case VERY_GOOD = 'juda_yaxshi';
    case GOOD = 'yaxshi';
    case AVERAGE = 'ortacha';
    case NEEDS_REPAIR = 'tamir_kerak';

    public function label(): string
    {
        return match ($this) {
            self::VERY_GOOD => 'Juda yaxshi',
            self::GOOD => 'Yaxshi',
            self::AVERAGE => 'O\'rtacha',
            self::NEEDS_REPAIR => 'Ta\'mir kerak',
        };
    }
}
