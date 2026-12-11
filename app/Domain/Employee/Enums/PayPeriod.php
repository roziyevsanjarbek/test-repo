<?php

namespace App\Domain\Employee\Enums;

enum PayPeriod: string
{
    case MONTHLY = 'monthly';
    case WEEKLY = 'weekly';
    case DAILY = 'daily';
    case HOURLY = 'hourly';
}