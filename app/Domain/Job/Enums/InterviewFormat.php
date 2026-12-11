<?php

namespace App\Domain\Job\Enums;

enum InterviewFormat: string
{
    case PHONE = 'phone';
    case OFFICE = 'office';
    case ONLINE = 'online';
}
