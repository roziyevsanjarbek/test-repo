<?php

namespace App\Domain\TruckMarket\Enums;

enum TransmissionType: string
{
    case MANUAL = 'mexanika';
    case AUTOMATIC = 'avtomat';
    case ROBOT = 'robot';

    public function label(): string
    {
        return match ($this) {
            self::MANUAL => 'Mexanika',
            self::AUTOMATIC => 'Avtomat',
            self::ROBOT => 'Robot',
        };
    }
}
