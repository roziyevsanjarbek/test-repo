<?php


use App\Http\Controllers\LookupController;



Route::prefix('lookup')->group(function () {
    Route::get('countries', [LookupController::class, 'countries']);
    Route::get('states', [LookupController::class, 'states']); // ?country_id=236 — provinces
    Route::get('cities', [LookupController::class, 'cities']); // ?country_id=1
    Route::get('transport-types', [LookupController::class, 'transportTypes']);
    Route::get('currencies', [LookupController::class, 'currencies']);
});
