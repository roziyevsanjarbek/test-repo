<?php

use App\Http\Controllers\LogiHub\Transport\TransportOfferRequestController;
use Illuminate\Support\Facades\Route;

/*
| Requests for a driver's or carrier's offered truck. They are sent from
| another app through the API (no sending endpoint here yet); the offer's
| owner accepts or rejects, completes the deal and reviews the requester.
*/
Route::controller(TransportOfferRequestController::class)->group(function () {
    Route::middleware(['auth:driver,carrier', 'feature:transport_offers'])->group(function () {
        Route::post('transport-offer-requests/{id}/accept', 'accept');
        Route::post('transport-offer-requests/{id}/reject', 'reject');
        Route::get('transport-offer-requests', 'index');
        Route::post('transport-offer-requests/{id}/complete', 'complete');
        Route::post('transport-offer-requests/{id}/reviews', 'storeReview');
    });
});
