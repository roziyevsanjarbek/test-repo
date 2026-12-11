<?php

namespace App\Helpers;

class PhoneHelper
{
    public static function clean(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $cleaned = str_replace(['[', ']', '"', '+'], '', $phone);
        $cleaned = preg_replace('/[^0-9]/', '', trim($cleaned));

        if (strlen($cleaned) === 9 && !str_starts_with($cleaned, '998')) {
            $cleaned = '998' . $cleaned;
        }

        return '+' . $cleaned;
    }
}