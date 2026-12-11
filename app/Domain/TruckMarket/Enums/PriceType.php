<?php

namespace App\Domain\TruckMarket\Enums;

enum PriceType: string
{
    case FIXED = 'qatiy';
    case NEGOTIABLE = 'kelishiladi';

    public function label(): string
    {
        return match ($this) {
            self::FIXED => 'Qat\'iy narx',
            self::NEGOTIABLE => 'Kelishiladi',
        };
    }
}
