<?php

use App\Http\Controllers\Api\TruckMarket\AccidentHistoryController;
use App\Http\Controllers\Api\TruckMarket\AxleDetailController;
use App\Http\Controllers\Api\TruckMarket\BrakeSystemController;
use App\Http\Controllers\Api\TruckMarket\CabinFeatureController;
use App\Http\Controllers\Api\TruckMarket\ElectronicsDiagnosticsController;
use App\Http\Controllers\Api\TruckMarket\EngineDetailController;
use App\Http\Controllers\Api\TruckMarket\FuelSystemController;
use App\Http\Controllers\Api\TruckMarket\ListingDefectController;
use App\Http\Controllers\Api\TruckMarket\ListingDocumentController;
use App\Http\Controllers\Api\TruckMarket\ListingMediaController;
use App\Http\Controllers\Api\TruckMarket\MaintenanceRecordController;
use App\Http\Controllers\Api\TruckMarket\PublicTruckListingController;
use App\Http\Controllers\Api\TruckMarket\SuspensionComponentController;
use App\Http\Controllers\Api\TruckMarket\TireController;
use App\Http\Controllers\Api\TruckMarket\TransmissionDetailController;
use App\Http\Controllers\Api\TruckMarket\TruckListingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Truck Marketplace (fura oldi-sotdi)
|--------------------------------------------------------------------------
| One controller set shared by both seller guards (Driver,
| Carrier — Admin is never a seller, see admin-truck-market.php for
| its moderation-only routes) plus a public, unauthenticated browse/search
| surface. See docs/architecture/truck-marketplace.md §3 and §6.
*/

Route::prefix('truck-listings')->name('truck-listings.public.')->group(function () {
    Route::get('/', [PublicTruckListingController::class, 'index'])->name('index');
    Route::get('/{id}', [PublicTruckListingController::class, 'show'])->name('show');
    Route::get('/{id}/similar', [PublicTruckListingController::class, 'similar'])->name('similar');
});

foreach (['driver', 'carrier'] as $guard) {
    Route::prefix($guard.'/truck-listings')
        ->name($guard.'.truck-listings.')
        ->middleware(['auth:'.$guard, 'feature:truck_market'])
        ->group(function () {
            Route::get('/', [TruckListingController::class, 'index'])->name('index');
            Route::post('/', [TruckListingController::class, 'store'])->name('store');
            Route::get('/{id}', [TruckListingController::class, 'show'])->name('show');
            Route::patch('/{id}', [TruckListingController::class, 'update'])->name('update');
            Route::delete('/{id}', [TruckListingController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/publish', [TruckListingController::class, 'publish'])->name('publish');
            Route::post('/{id}/sold', [TruckListingController::class, 'markSold'])->name('sold');
            Route::post('/{id}/archive', [TruckListingController::class, 'archive'])->name('archive');

            Route::put('/{truckListingId}/engine', [EngineDetailController::class, 'update'])->name('engine.update');
            Route::put('/{truckListingId}/transmission', [TransmissionDetailController::class, 'update'])->name('transmission.update');
            Route::put('/{truckListingId}/axle', [AxleDetailController::class, 'update'])->name('axle.update');
            Route::put('/{truckListingId}/brakes', [BrakeSystemController::class, 'update'])->name('brakes.update');
            Route::put('/{truckListingId}/electronics', [ElectronicsDiagnosticsController::class, 'update'])->name('electronics.update');
            Route::put('/{truckListingId}/fuel-system', [FuelSystemController::class, 'update'])->name('fuel-system.update');
            Route::put('/{truckListingId}/cabin', [CabinFeatureController::class, 'update'])->name('cabin.update');
            Route::put('/{truckListingId}/accident-history', [AccidentHistoryController::class, 'update'])->name('accident-history.update');

            Route::get('/{truckListingId}/tires', [TireController::class, 'index'])->name('tires.index');
            Route::post('/{truckListingId}/tires', [TireController::class, 'store'])->name('tires.store');
            Route::delete('/{truckListingId}/tires/{tireId}', [TireController::class, 'destroy'])->name('tires.destroy');

            Route::get('/{truckListingId}/suspension-components', [SuspensionComponentController::class, 'index'])->name('suspension-components.index');
            Route::post('/{truckListingId}/suspension-components', [SuspensionComponentController::class, 'store'])->name('suspension-components.store');
            Route::delete('/{truckListingId}/suspension-components/{componentId}', [SuspensionComponentController::class, 'destroy'])->name('suspension-components.destroy');

            Route::get('/{truckListingId}/maintenance-records', [MaintenanceRecordController::class, 'index'])->name('maintenance-records.index');
            Route::post('/{truckListingId}/maintenance-records', [MaintenanceRecordController::class, 'store'])->name('maintenance-records.store');
            Route::delete('/{truckListingId}/maintenance-records/{recordId}', [MaintenanceRecordController::class, 'destroy'])->name('maintenance-records.destroy');

            Route::get('/{truckListingId}/defects', [ListingDefectController::class, 'index'])->name('defects.index');
            Route::post('/{truckListingId}/defects', [ListingDefectController::class, 'store'])->name('defects.store');
            Route::delete('/{truckListingId}/defects/{defectId}', [ListingDefectController::class, 'destroy'])->name('defects.destroy');

            Route::get('/{truckListingId}/media', [ListingMediaController::class, 'index'])->name('media.index');
            Route::post('/{truckListingId}/media', [ListingMediaController::class, 'store'])->name('media.store');
            Route::delete('/{truckListingId}/media/{mediaId}', [ListingMediaController::class, 'destroy'])->name('media.destroy');

            Route::get('/{truckListingId}/documents', [ListingDocumentController::class, 'index'])->name('documents.index');
            Route::post('/{truckListingId}/documents', [ListingDocumentController::class, 'store'])->name('documents.store');
            Route::delete('/{truckListingId}/documents/{documentId}', [ListingDocumentController::class, 'destroy'])->name('documents.destroy');
        });
}
