<?php

namespace App\Domain\Wallet\Enums;

enum WalletTransactionType: string
{
    case CREDIT = 'credit'; // balansga qo'shildi (to'ldirish)
    case DEBIT = 'debit';   // balansdan yechildi (xizmat uchun to'lov)
}
