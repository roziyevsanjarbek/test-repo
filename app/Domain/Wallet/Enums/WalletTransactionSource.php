<?php

namespace App\Domain\Wallet\Enums;

/**
 * How money entered/left the wallet. Only MANUAL exists in code today (an
 * admin credits a balance by hand) — PAYME/CLICK are reserved so wiring up
 * either gateway later is a new case + a new Action, not a schema change.
 */
enum WalletTransactionSource: string
{
    case MANUAL = 'manual';
    case PAYME = 'payme';
    case CLICK = 'click';
}
