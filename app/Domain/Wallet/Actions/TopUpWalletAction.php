<?php

namespace App\Domain\Wallet\Actions;

use App\Domain\Wallet\Enums\WalletTransactionSource;
use App\Domain\Wallet\Enums\WalletTransactionStatus;
use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * How money enters a wallet — either an admin credits it by hand
 * ($admin set, $source = MANUAL), or a Click/Payme webhook confirms a real
 * payment ($admin = null, $source = CLICK/PAYME, $reference pointing at
 * the gateway's own transaction row) — same ledger, same balance update,
 * only who/what triggered it differs.
 */
class TopUpWalletAction
{
    /**
     * @throws Throwable
     */
    public function execute(
        Model $owner,
        float $amount,
        ?Model $admin = null,
        ?string $reason = null,
        WalletTransactionSource $source = WalletTransactionSource::MANUAL,
        ?Model $reference = null,
    ): Wallet {
        return DB::transaction(function () use ($owner, $amount, $admin, $reason, $source, $reference) {
            $wallet = $owner->wallet()->firstOrCreate([], ['balance' => 0]);

            $wallet->transactions()->create([
                'type' => WalletTransactionType::CREDIT,
                'amount' => $amount,
                'source' => $source,
                'status' => WalletTransactionStatus::COMPLETED,
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => $admin?->getKey(),
                ...WalletTransaction::creatorType($admin),
            ]);

            $wallet->increment('balance', $amount);

            return $wallet->fresh();
        });
    }
}
