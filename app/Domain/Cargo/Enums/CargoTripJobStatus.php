<?php

namespace App\Domain\Cargo\Enums;

enum CargoTripJobStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case CLOSED = 'closed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::PUBLISHED => 'Published',
            self::CLOSED => 'Closed',
            self::CANCELLED => 'Cancelled',
        };
    }

    /**
     * Still accepting new Driver applications.
     */
    public function isOpen(): bool
    {
        return $this === self::PUBLISHED;
    }
}
