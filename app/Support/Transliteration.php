<?php

namespace App\Support;

class Transliteration
{
    /**
     * Cyrillic-to-Latin map (the Russian passport/ICAO transliteration
     * scheme), so a Latin-typed search term can still match a Cyrillic
     * name. Expects already-lowercased input.
     */
    private const MAP = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
        'е' => 'e', 'ё' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
        'й' => 'i', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
        'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
        'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch',
        'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '',
        'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];

    public static function cyrillicToLatin(string $lowercaseText): string
    {
        return strtr($lowercaseText, self::MAP);
    }

    /**
     * Collapses Latin spellings that different people use for the same
     * Cyrillic sound (ы/й as "y" or "i", х as "kh" or "h", ц as "ts" or "c")
     * so a transliterated name and a freely-typed search term line up even
     * when they picked different spellings.
     */
    public static function normalizeLatinSpelling(string $lowercaseLatinText): string
    {
        return str_replace(['kh', 'ts', 'y'], ['h', 'c', 'i'], $lowercaseLatinText);
    }
}
