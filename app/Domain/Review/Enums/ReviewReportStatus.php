<?php

namespace App\Domain\Review\Enums;

enum ReviewReportStatus: string
{
    case PENDING = 'pending';
    /** Admin agreed — the review is hidden from listings and averages. */
    case UPHELD = 'upheld';
    /** Admin disagreed — the review stands. */
    case DISMISSED = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Awaiting review',
            self::UPHELD => 'Upheld',
            self::DISMISSED => 'Dismissed',
        };
    }

    public function isResolved(): bool
    {
        return $this !== self::PENDING;
    }
}
