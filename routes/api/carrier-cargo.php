<?php

use App\Http\Controllers\Api\Carrier\Cargo\AssignmentController;
use App\Http\Controllers\Api\Carrier\Cargo\EgsLoadController;
use App\Http\Controllers\Api\Carrier\Cargo\TrackingController;
use App\Http\Controllers\Api\Carrier\Cargo\TripJobApplicationController;
use App\Http\Controllers\Api\Carrier\Cargo\TripJobController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Carrier — EGS loads, trips (assignments + tracking) and one-off trip jobs
|--------------------------------------------------------------------------
| Loads come only from the EGS CRM (Zanjeer); nobody posts cargo on this
| platform. A trip is created when the carrier accepts a driver for one of
| its one-off trip jobs.
*/
Route::prefix('carrier')->name('carrier.cargo.')->middleware('auth:carrier')->group(function () {
    Route::middleware('feature:cargos')->group(function () {
        Route::get('egs-loads', [EgsLoadController::class, 'index'])->name('egs-loads.index');
        Route::get('egs-loads/map', [EgsLoadController::class, 'map'])->name('egs-loads.map');
    });

    Route::middleware('feature:assignments')->group(function () {
        Route::get('assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('assignments/{assignmentId}', [AssignmentController::class, 'show'])->name('assignments.show');
        Route::post('assignments/{assignmentId}/confirm', [AssignmentController::class, 'confirm'])->name('assignments.confirm');
        Route::post('assignments/{assignmentId}/assign-driver', [AssignmentController::class, 'assignDriver'])->name('assignments.assign-driver');
        Route::get('assignments/{assignmentId}/tracking', [TrackingController::class, 'show'])->name('assignments.tracking');

        Route::post('assignments/{assignmentId}/review-driver', [AssignmentController::class, 'reviewDriver'])->name('assignments.review-driver');
    });

    /*
    |----------------------------------------------------------------------
    | One-trip jobs: lining up an outside Driver for one trip the carrier
    | found outside the platform — as an alternative to assign-driver (its
    | own Employees).
    |----------------------------------------------------------------------
    */
    Route::middleware('feature:trip_jobs')->group(function () {
        Route::post('trip-jobs', [TripJobController::class, 'store'])->name('trip-jobs.store');
        Route::get('trip-jobs', [TripJobController::class, 'index'])->name('trip-jobs.index');
        Route::get('trip-jobs/{tripJobId}', [TripJobController::class, 'show'])->name('trip-jobs.show');
        Route::put('trip-jobs/{tripJobId}', [TripJobController::class, 'update'])->name('trip-jobs.update');
        Route::post('trip-jobs/{tripJobId}/publish', [TripJobController::class, 'publish'])->name('trip-jobs.publish');
        Route::post('trip-jobs/{tripJobId}/cancel', [TripJobController::class, 'cancel'])->name('trip-jobs.cancel');

        Route::get('trip-jobs/{tripJobId}/applications', [TripJobApplicationController::class, 'index'])->name('trip-jobs.applications.index');
        Route::get('trip-jobs/{tripJobId}/applications/{applicationId}', [TripJobApplicationController::class, 'show'])->name('trip-jobs.applications.show');
        Route::post('trip-jobs/{tripJobId}/applications/{applicationId}/accept', [TripJobApplicationController::class, 'accept'])->name('trip-jobs.applications.accept');
        Route::post('trip-jobs/{tripJobId}/applications/{applicationId}/reject', [TripJobApplicationController::class, 'reject'])->name('trip-jobs.applications.reject');
    });
});
