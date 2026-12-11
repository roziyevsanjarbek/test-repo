<?php

use App\Http\Controllers\Api\Driver\NotificationSettingsController;
use App\Http\Controllers\Api\Shared\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| "My notifications" — shared across all three guards
|--------------------------------------------------------------------------
| `?filter=cargo` (comma-separated for several) narrows by what the
| notification is about — the `notifiable` morph. Driver gets these as an
| Expo push too; Carrier and Admin in real time on
| `recipient.{guard}.{id}`.
*/
// Driver app: turn push notifications on/off — a master switch and one per
// category. Registered first; `{id}` below is numeric-only anyway.
Route::prefix('driver/notifications/settings')
    ->name('driver.notifications.settings.')
    ->middleware('auth:driver')
    ->group(function () {
        Route::get('/', [NotificationSettingsController::class, 'show'])->name('show');
        Route::put('/', [NotificationSettingsController::class, 'update'])->name('update');
    });

foreach (['driver', 'carrier', 'admin'] as $guard) {
    Route::prefix($guard.'/notifications')
        ->name($guard.'.notifications.')
        ->middleware('auth:'.$guard)
        ->group(function () use ($guard) {
            Route::get('/', [NotificationController::class, 'index'])->name('index')->defaults('guard', $guard);
            Route::get('/undercount', [NotificationController::class, 'undercount'])->name('undercount')->defaults('guard', $guard);
            Route::post('/mark-all-as-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-as-read')->defaults('guard', $guard);
            Route::post('/mark-as-read/{type}', [NotificationController::class, 'markAllAsReadByType'])->name('mark-as-read-by-type')->defaults('guard', $guard);
            Route::get('/{id}', [NotificationController::class, 'show'])->whereNumber('id')->name('show')->defaults('guard', $guard);
            Route::put('/{id}', [NotificationController::class, 'update'])->whereNumber('id')->name('update')->defaults('guard', $guard);
        });
}
