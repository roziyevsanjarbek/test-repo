<?php

namespace App\Domain\Driver\Enums;

/** On twin wheels, which of the pair. Single wheels leave it empty. */
enum TirePlace: string
{
    case OUTER = 'outer';
    case INNER = 'inner';
}
