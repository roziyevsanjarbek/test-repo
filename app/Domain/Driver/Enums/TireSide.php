<?php

namespace App\Domain\Driver\Enums;

enum TireSide: string
{
    case LEFT = 'left';
    case RIGHT = 'right';
    /** The spare wheel; axle and place stay empty. */
    case SPARE = 'spare';
}
