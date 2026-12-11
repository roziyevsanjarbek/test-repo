<?php

namespace App\Domain\TruckMarket\Enums;

enum YesNoUnknown: string
{
    case YES = 'ha';
    case NO = 'yoq';
    case UNKNOWN = 'bilmayman';

    public function label(): string
    {
        return match ($this) {
            self::YES => 'Ha',
            self::NO => 'Yo\'q',
            self::UNKNOWN => 'Bilmayman',
        };
    }
}
