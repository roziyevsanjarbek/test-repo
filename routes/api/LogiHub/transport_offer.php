<?php

use App\Http\Controllers\LogiHub\Transport\TransportOfferBrowseController;
use App\Http\Controllers\LogiHub\Transport\TransportOfferController;
use Illuminate\Support\Facades\Route;

// Browsing: drivers and carriers compare offers.
Route::middleware(['auth:driver,carrier', 'feature:transport_offers'])->group(function () {
    Route::get('transport-offers/browse', [TransportOfferBrowseController::class, 'index']);
    Route::get('transport-offers/browse/map', [TransportOfferBrowseController::class, 'map']);
    Route::get('transport-offers/browse/{id}', [TransportOfferBrowseController::class, 'show']);
    Route::post('transport-offers/{id}/contact', [TransportOfferBrowseController::class, 'contact']);
});

// Posting and managing one's own offers: only those who have a truck.
Route::middleware(['auth:driver,carrier', 'feature:transport_offers'])->group(function () {
    Route::apiResource('transport-offers', TransportOfferController::class);
});
