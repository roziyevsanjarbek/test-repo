<?php

use App\Http\Controllers\Api\Shared\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| "My wallet" — shared across all four owner guards
|--------------------------------------------------------------------------
| Balance + transaction history, plus a Click checkout link to top up by
| card. Admin can still top up/correct any actor's wallet by hand
| regardless, see /admin/actors/{type}/{id}/wallet(/top-up|/debit) in
| routes/api/Admin/admin.php.
*/
foreach (['driver', 'carrier'] as $guard) {
    Route::get($guard . '/wallet', [WalletController::class, 'show'])
        ->middleware('auth:' . $guard);

    Route::get($guard . '/wallet/click-link', [WalletController::class, 'clickLink'])
        ->middleware('auth:' . $guard);
}
