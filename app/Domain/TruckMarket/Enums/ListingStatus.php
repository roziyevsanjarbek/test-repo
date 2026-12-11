<?php

namespace App\Domain\TruckMarket\Enums;

enum ListingStatus: string
{
    case DRAFT = 'qoralama';
    case ACTIVE = 'faol';
    case SOLD = 'sotilgan';
    case ARCHIVED = 'arxivlangan';
    case IN_MODERATION = 'moderatsiyada';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Qoralama',
            self::ACTIVE => 'Faol',
            self::SOLD => 'Sotilgan',
            self::ARCHIVED => 'Arxivlangan',
            self::IN_MODERATION => 'Moderatsiyada',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::ACTIVE;
    }
}
