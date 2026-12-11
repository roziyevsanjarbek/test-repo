<?php

namespace App\Domain\Cargo\Enums;

enum CargoTripApplicationStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::ACCEPTED => 'Accepted',
            self::REJECTED => 'Rejected',
            self::WITHDRAWN => 'Withdrawn',
        };
    }

    /**
     * A responded/closed application can no longer be accepted, rejected or withdrawn.
     */
    public function isFinal(): bool
    {
        return $this !== self::PENDING;
    }
}
