<?php

namespace App\Enums;

enum TransportOfferRequestStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Kutilmoqda',
            self::ACCEPTED => 'Qabul qilindi',
            self::COMPLETED => 'Yakunlandi',
            self::REJECTED => 'Rad etildi',
            self::WITHDRAWN => 'Bekor qilindi',
            self::EXPIRED => 'Muddati tugadi',
        };
    }

    /**
     * A responded/closed request can no longer be accepted, rejected or withdrawn.
     */
    public function isFinal(): bool
    {
        return $this !== self::PENDING;
    }
}
