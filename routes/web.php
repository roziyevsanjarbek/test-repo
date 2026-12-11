<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// The privacy policy document: opened in the app's WebView (the URL comes
// from GET /api/{guard}/privacy-policy) and in any browser.
Route::view('/privacy-policy', 'privacy-policy')->name('privacy-policy');

// The carriers' own policy, once IziCarrier's admins publish one (admin panel → Settings).
Route::get('/privacy-policy/carrier', function () {
    abort_unless(class_exists(App\Domain\Carrier\Admin\CarrierPrivacyPolicy::class) && App\Domain\Carrier\Admin\CarrierPrivacyPolicy::hasOwn(), 404);

    return view('carrier-privacy-policy');
})->name('carrier-privacy-policy');
