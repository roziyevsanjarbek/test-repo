<?php

namespace App\Domain\TruckMarket\Enums;

enum FuelType: string
{
    case DIESEL = 'dizel';
    case PETROL = 'benzin';
    case GAS = 'gaz';
    case HYBRID = 'gibrid';
    case ELECTRIC = 'elektr';

    public function label(): string
    {
        return match ($this) {
            self::DIESEL => 'Dizel',
            self::PETROL => 'Benzin',
            self::GAS => 'Gaz',
            self::HYBRID => 'Gibrid',
            self::ELECTRIC => 'Elektr',
        };
    }
}
