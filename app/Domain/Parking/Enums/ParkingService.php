<?php

namespace App\Domain\Parking\Enums;

/** What a truck parking offers. */
enum ParkingService: string
{
    case GUARD = 'guard';
    case FENCES = 'fences';
    case VIDEO = 'video';
    case LIGHTING = 'lighting';
    case FUEL = 'fuel';
    case ELECTRICITY = 'electricity';
    case DANGEROUS_GOODS = 'dangerous_goods';
    case CAFE = 'cafe';
    case HOTEL = 'hotel';
    case SANITARY = 'sanitary';
    case WASH = 'wash';
    case REPAIR = 'repair';
    case MEDICAL = 'medical';

    /** The service behind a TRANSPark icon name (ico_<name>.png). */
    public static function fromTransParkIcon(string $icon): ?self
    {
        return match ($icon) {
            'guard' => self::GUARD,
            'fences' => self::FENCES,
            'video' => self::VIDEO,
            'flood_lit' => self::LIGHTING,
            'fuel' => self::FUEL,
            'electric_connection' => self::ELECTRICITY,
            'dg_trucks' => self::DANGEROUS_GOODS,
            'cafe' => self::CAFE,
            'hotel' => self::HOTEL,
            'sanitaries' => self::SANITARY,
            'wash' => self::WASH,
            'repair' => self::REPAIR,
            'medical' => self::MEDICAL,
            default => null,
        };
    }
}
