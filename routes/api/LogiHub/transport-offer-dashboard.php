<?php

use App\Http\Controllers\LogiHub\Transport\TransportOfferBrowseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web dashboard — TransportOffer board (public, no auth)
|--------------------------------------------------------------------------
| Same browse/show logic as the Driver-only `transport-offers/browse`
| routes (routes/api/LogiHub/transport_offer.php) — reuses
| TransportOfferBrowseController::index()/show() directly, no duplicated
| controller. TransportOfferResource was already city-level/contact-free,
| so no new Resource was needed here (unlike Cargo). The existing
| `contact` action stays Driver-only (it opens a real chat conversation,
| which needs an authenticated actor on both ends) — not exposed here.
*/
Route::prefix('dashboard')
    ->name('dashboard.transport-offer.')
    ->group(function () {
        Route::get('transport-offers', [TransportOfferBrowseController::class, 'index'])->name('index');
        Route::get('transport-offers/map', [TransportOfferBrowseController::class, 'map'])->name('map');
        Route::get('transport-offers/popular-routes', [TransportOfferBrowseController::class, 'popularRoutes'])->name('popular-routes');
        Route::get('transport-offers/{id}', [TransportOfferBrowseController::class, 'show'])->name('show');
        Route::get('transport-offers/{id}/similar', [TransportOfferBrowseController::class, 'similar'])->name('similar');
    });
