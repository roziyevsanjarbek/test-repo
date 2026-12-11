<?php

use App\Http\Controllers\Api\Shared\PrivacyPolicyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Privacy policy acceptance — shared across both actor guards
|--------------------------------------------------------------------------
| Carrier already captures acceptance at registration
| time; Driver has no registration form (phone/OTP only) so its mobile
| client calls GET .../privacy-policy on first launch/login, shows the
| acceptance modal when `needs_acceptance` is true, then POSTs .../accept.
| The same pair also covers re-consent for any guard once
| PrivacyPolicy::CURRENT_VERSION is bumped.
*/
foreach (['driver', 'carrier'] as $guard) {
    Route::prefix($guard . '/privacy-policy')
        ->name($guard . '.privacy-policy.')
        ->middleware('auth:' . $guard)
        ->group(function () {
            Route::get('/', [PrivacyPolicyController::class, 'status'])->name('status');
            Route::post('/accept', [PrivacyPolicyController::class, 'accept'])->name('accept');
        });
}
