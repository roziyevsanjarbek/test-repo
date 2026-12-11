<?php

namespace App\Domain\Employee\Enums;

enum TerminationType: string
{
    case RESIGNED = 'resigned';
    case FIRED = 'fired';
    case CONTRACT_EXPIRED = 'contract_expired';
    case MUTUAL_AGREEMENT = 'mutual_agreement';
    case OTHER = 'other';
}