<?php

namespace App\Domain\Wallet\Actions;

use App\Domain\Wallet\Enums\WalletTransactionSource;
use App\Domain\Wallet\Enums\WalletTransactionStatus;
use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The counterpart to TopUpWalletAction — an admin manually corrects a
 * balance downward (e.g. support processed a refund for a mistaken
 * top-up outside the app, and the wallet's own balance now needs to
 * match reality again). Not exposed to the wallet owner themselves —
 * same "admin-only, by hand" model as topping up.
 */
class DebitWalletAction
{
    /**
     * @throws Throwable
     */
    public function execute(Model $owner, float $amount, Model $admin, ?string $reason = null): Wallet
    {
        return DB::transaction(function () use ($owner, $amount, $admin, $reason) {
            $wallet = $owner->wallet()->firstOrCreate([], ['balance' => 0]);

            if ($wallet->balance < $amount) {
                throw new ApiException('response.wallet.insufficient_balance', [
                    'balance' => $wallet->balance,
                    'amount' => $amount,
                ], 422);
            }

            $wallet->transactions()->create([
                'type' => WalletTransactionType::DEBIT,
                'amount' => $amount,
                'source' => WalletTransactionSource::MANUAL,
                'status' => WalletTransactionStatus::COMPLETED,
                'reason' => $reason,
                'created_by' => $admin->getKey(),
                ...WalletTransaction::creatorType($admin),
            ]);

            $wallet->decrement('balance', $amount);

            return $wallet->fresh();
        });
    }
}
