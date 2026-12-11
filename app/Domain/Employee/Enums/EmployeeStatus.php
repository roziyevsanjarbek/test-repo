<?php

namespace App\Domain\Employee\Enums;

enum EmployeeStatus: string
{
    case ACTIVE = 'active';
    case PAUSED = 'paused';
    case ENDED = 'ended';

    case TERMINATED = 'terminated';
}