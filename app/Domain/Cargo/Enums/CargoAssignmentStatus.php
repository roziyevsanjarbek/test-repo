<?php

namespace App\Domain\Cargo\Enums;

enum CargoAssignmentStatus: string
{
    case ASSIGNED = 'assigned';
    case ACCEPTED = 'accepted';
    case STARTED = 'started';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ASSIGNED => 'Assigned',
            self::ACCEPTED => 'Accepted',
            self::STARTED => 'Started',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }
}
