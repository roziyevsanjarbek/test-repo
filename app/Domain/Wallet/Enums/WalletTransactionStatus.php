<?php

namespace App\Domain\Wallet\Enums;

enum WalletTransactionStatus: string
{
    case PENDING = 'pending';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
}
