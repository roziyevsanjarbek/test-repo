<?php

namespace App\Http\Controllers\Api\Admin\Wallet;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Wallet\Actions\DebitWalletAction;
use App\Domain\Wallet\Actions\TopUpWalletAction;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin-side wallet management for either owner type. Unlike
 * Admin\ActorRoleController (carrier only — driver has
 * no role system), Driver IS included here — a driver's wallet is exactly
 * as valid as any other actor's.
 */
class WalletController extends Controller
{
    private const ALLOWED_TYPES = ['driver', 'carrier'];

    public function show(string $type, int $id): JsonResponse
    {
        $owner = $this->resolveOwner($type, $id);
        $wallet = $owner->wallet;

        return $this->success([
            'balance' => $wallet?->balance ?? 0,
            'transactions' => $wallet
                ? $wallet->transactions()->latest()->limit(50)->get()
                : [],
        ]);
    }

    public function topUp(Request $request, string $type, int $id, TopUpWalletAction $topUpWallet): JsonResponse
    {
        $owner = $this->resolveOwner($type, $id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $wallet = $topUpWallet->execute(
            $owner,
            (float) $validated['amount'],
            $request->user(),
            $validated['reason'] ?? null,
        );

        $this->audit($request, 'wallet.topped_up', $owner, $validated);

        return $this->success([
            'balance' => $wallet->balance,
        ], 'wallet.topped_up');
    }

    /**
     * Manual correction the other direction — e.g. support refunded a
     * mistaken top-up outside the app (bank/Click), and the wallet's own
     * balance needs to match reality again. Not a "withdrawal" feature
     * for the owner themselves.
     */
    public function debit(Request $request, string $type, int $id, DebitWalletAction $debitWallet): JsonResponse
    {
        $owner = $this->resolveOwner($type, $id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $wallet = $debitWallet->execute(
            $owner,
            (float) $validated['amount'],
            $request->user(),
            $validated['reason'],
        );

        $this->audit($request, 'wallet.debited', $owner, $validated);

        return $this->success([
            'balance' => $wallet->balance,
        ], 'wallet.debited');
    }

    /** IziCarrier's own admins (the class exists only in IziCarrier) are written to its audit log. */
    private function audit(Request $request, string $action, Model $owner, array $changes): void
    {
        if ($request->user()->getMorphClass() === 'carrier_admin') {
            AuditLog::record($action, $owner, $changes);
        }
    }

    private function resolveOwner(string $type, int $id)
    {
        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            throw ValidationException::withMessages([
                'type' => ["'{$type}' is not a wallet-eligible actor type."],
            ]);
        }

        $modelClass = Relation::getMorphedModel($type);

        return $modelClass::findOrFail($id);
    }
}
