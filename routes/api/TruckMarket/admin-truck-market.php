<?php

use App\Http\Controllers\Api\Admin\TruckMarket\AdminTruckListingController;
use App\Http\Controllers\Api\Admin\TruckMarket\ListingDocumentRedactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Truck Marketplace — Admin moderation only (Admin is never a seller)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/truck-listings')->name('admin.truck-listings.')->middleware('auth:admin')->group(function () {
    Route::get('/', [AdminTruckListingController::class, 'index'])->name('index');
    Route::get('/{id}', [AdminTruckListingController::class, 'show'])->name('show');
    Route::post('/{id}/approve', [AdminTruckListingController::class, 'approve'])->name('approve');
    Route::post('/{id}/reject', [AdminTruckListingController::class, 'reject'])->name('reject');

    Route::post('/documents/{documentId}/redacted-file', [ListingDocumentRedactionController::class, 'store'])->name('documents.redacted-file');
});
