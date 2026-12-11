<?php

namespace App\Domain\Driver\Enums;

/** What was done to a unit during a repair. */
enum ServiceAction: string
{
    case REPLACED = 'replaced';
    case REPAIRED = 'repaired';
    case ADJUSTED = 'adjusted';
    case CHECKED = 'checked';
}
