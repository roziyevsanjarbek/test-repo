<?php

namespace App\Domain\Review\Enums;

/**
 * Per-aspect scores that sit alongside a review's single overall `rating`.
 * Which aspects are offered depends on who is being reviewed — a carrier is
 * not rated on "condition of the cargo", which is the driver's doing.
 */
enum ReviewCategory: string
{
    case PUNCTUALITY = 'punctuality';
    case COMMUNICATION = 'communication';
    case CARGO_CONDITION = 'cargo_condition';
    case PROFESSIONALISM = 'professionalism';

    public function label(): string
    {
        return match ($this) {
            self::PUNCTUALITY => 'Punctuality',
            self::COMMUNICATION => 'Communication',
            self::CARGO_CONDITION => 'Condition of the cargo on arrival',
            self::PROFESSIONALISM => 'Professionalism',
        };
    }

    /**
     * The aspects that make sense for a given reviewee morph alias
     * ('driver', 'carrier'). An unknown type gets the neutral set
     * rather than an error — a new actor type must not break reviewing.
     *
     * @return array<int, self>
     */
    public static function forRevieweeType(string $morphAlias): array
    {
        return match ($morphAlias) {
            'driver' => [self::PUNCTUALITY, self::COMMUNICATION, self::CARGO_CONDITION, self::PROFESSIONALISM],
            'carrier' => [self::PUNCTUALITY, self::COMMUNICATION, self::PROFESSIONALISM],
            default => [self::COMMUNICATION, self::PROFESSIONALISM],
        };
    }

    /**
     * Every category that exists, regardless of reviewee — what request
     * validation checks a key against before the reviewee is known.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<int, string> */
    public static function valuesForRevieweeType(string $morphAlias): array
    {
        return array_map(fn (self $c) => $c->value, self::forRevieweeType($morphAlias));
    }
}
