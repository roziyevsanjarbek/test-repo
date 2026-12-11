<?php

namespace App\Domain\Wallet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * `balance` is a denormalized running total — never write it directly
 * outside the Wallet Actions (a later step), which keep it consistent
 * with the wallet_transactions ledger inside a DB transaction.
 */
class Wallet extends Model
{
    protected $fillable = [
        'walletable_id',
        'walletable_type',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    public function walletable(): MorphTo
    {
        return $this->morphTo();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
