<?php

namespace App\Http\Controllers\Api\Shared;

use App\Domain\Click\Support\ClickCheckoutLink;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shared across driver/carrier — "my own wallet" balance,
 * transaction history, and (now) self-service top-up via Click. Admin can
 * still top up/correct any actor's wallet by hand regardless (see
 * Api\Admin\Wallet\WalletController) — the two paths don't conflict, same
 * ledger either way.
 */
class WalletController extends Controller
{
    private const GUARDS = ['driver', 'carrier'];

    public function show(Request $request): JsonResponse
    {
        $owner = $this->resolveActor($request);
        $wallet = $owner->wallet;

        return $this->success([
            'balance' => $wallet?->balance ?? 0,
            'transactions' => $wallet
                ? $wallet->transactions()->latest()->paginate($request->integer('per_page', 20))
                : [],
        ]);
    }

    /**
     * Checkout link to top up my own wallet by card via Click. The
     * balance only actually increases later, when Click's webhook
     * confirms the payment (see
     * App\Domain\Click\Actions\CompleteClickTransactionAction).
     */
    public function clickLink(Request $request, ClickCheckoutLink $checkout): JsonResponse
    {
        $owner = $this->resolveActor($request);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'return_url' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->success($checkout->build($owner, (float) $validated['amount'], $validated['return_url'] ?? null));
    }

    private function resolveActor(Request $request): Model
    {
        foreach (self::GUARDS as $guard) {
            if ($user = $request->user($guard)) {
                return $user;
            }
        }

        abort(401, 'Unauthenticated.');
    }
}
