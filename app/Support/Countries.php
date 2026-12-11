<?php

namespace App\Support;

class Countries
{
    private const NAMES = [
        'RU' => 'Rossiya',
        'UZ' => "O'zbekiston",
        'KZ' => "Qozog'iston",
        'KG' => "Qirg'iziston",
        'TJ' => 'Tojikiston',
        'TM' => 'Turkmaniston',
        'TR' => 'Turkiya',
        'CN' => 'Xitoy',
        'SG' => 'Singapur',
        'LT' => 'Litva',
        'BY' => 'Belarus',
        'GE' => 'Gruziya',
    ];

    public static function name(?string $code): ?string
    {
        return $code ? (self::NAMES[strtoupper($code)] ?? null) : null;
    }

    public static function flagUrl(?string $code): ?string
    {
        return $code ? 'https://flagcdn.com/w80/' . strtolower($code) . '.png' : null;
    }
}
