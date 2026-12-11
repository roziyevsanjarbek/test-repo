<?php

namespace App\Domain\Review\Enums;

enum ReviewReportReason: string
{
    case FALSE_INFORMATION = 'false_information';
    case ABUSIVE = 'abusive';
    case SPAM = 'spam';
    case WRONG_PERSON = 'wrong_person';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FALSE_INFORMATION => 'Contains false information',
            self::ABUSIVE => 'Abusive or offensive',
            self::SPAM => 'Spam or advertising',
            self::WRONG_PERSON => 'Written about the wrong person',
            self::OTHER => 'Other',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
