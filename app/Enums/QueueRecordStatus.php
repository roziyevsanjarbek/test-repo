<?php

namespace App\Enums;

enum QueueRecordStatus: string
{
    case InQueue  = 'in_queue';
    case Passed   = 'passed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::InQueue  => 'Navbatda',
            self::Passed   => "O'tdi",
            self::Canceled => 'Bekor qilindi',
        };
    }
}
