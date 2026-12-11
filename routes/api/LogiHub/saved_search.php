<?php
// routes/api/saved_search.php

use App\Http\Controllers\LogiHub\SavedSearch\SavedSearchController;
use Illuminate\Support\Facades\Route;

foreach (['driver'] as $guard) {
    Route::middleware("auth:{$guard}")->prefix($guard)->group(function () use ($guard) {
        Route::apiResource('saved-searches', SavedSearchController::class)
            ->names("{$guard}.saved-searches");

        Route::post('saved-searches/{id}/toggle', [SavedSearchController::class, 'toggle'])
            ->name("{$guard}.saved-searches.toggle");
    });
}
