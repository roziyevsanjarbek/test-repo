<?php

use App\Http\Controllers\Api\Driver\Cargo\AssignmentController;
use App\Http\Controllers\Api\Driver\Cargo\TrackingController;
use App\Http\Controllers\Api\Driver\Cargo\TripJobApplicationController;
use App\Http\Controllers\Api\Driver\Cargo\TripJobController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Driver — trips (assignments + tracking) and one-off trip jobs
|--------------------------------------------------------------------------
| Under a `marketplace/` sub-prefix (the paths the Driver app already
| calls) — kept as its own path tree to avoid any route
| collision with other Driver features (routes/api/driver.php,
| routes/HH/api.php), which remain untouched. The legacy Organization/LogiHub
| Driver cargo vertical that used to claim plain `/api/driver/cargos*` and
| `/api/driver/cargo-applications*` has been removed.
*/
Route::prefix('driver/marketplace')->name('driver.cargo.')->middleware('auth:driver')->group(function () {
    Route::get('assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::get('assignments/{assignmentId}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::post('assignments/{assignmentId}/confirm', [AssignmentController::class, 'confirm'])->name('assignments.confirm');
    Route::post('assignments/{assignmentId}/status', [AssignmentController::class, 'updateStatus'])->name('assignments.status');
    Route::get('assignments/{assignmentId}/tracking', [TrackingController::class, 'show'])->name('assignments.tracking');
    Route::post('assignments/{assignmentId}/review', [AssignmentController::class, 'review'])->name('assignments.review');

    Route::post('location', [AssignmentController::class, 'updateLocation'])->name('location.update');

    /*
    |----------------------------------------------------------------------
    | One-trip jobs: browsing/applying to a Carrier's own-assignment
    | driver-wanted postings — no Employee relationship involved.
    |----------------------------------------------------------------------
    */
    Route::get('trip-jobs', [TripJobController::class, 'index'])->name('trip-jobs.index');
    Route::get('trip-jobs/{tripJobId}', [TripJobController::class, 'show'])->name('trip-jobs.show');
    Route::post('trip-jobs/{tripJobId}/apply', [TripJobApplicationController::class, 'store'])->name('trip-jobs.apply');

    Route::get('trip-job-applications', [TripJobApplicationController::class, 'index'])->name('trip-job-applications.index');
    Route::get('trip-job-applications/{applicationId}', [TripJobApplicationController::class, 'show'])->name('trip-job-applications.show');
    Route::post('trip-job-applications/{applicationId}/withdraw', [TripJobApplicationController::class, 'withdraw'])->name('trip-job-applications.withdraw');
});
