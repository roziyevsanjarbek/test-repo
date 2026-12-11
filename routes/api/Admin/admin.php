<?php

use App\Http\Controllers\Admin\ActorRoleController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\DriverTrackingController;
use App\Http\Controllers\Api\Admin\DriverController as AdminDriverListController;
use App\Http\Controllers\Api\Admin\Wallet\WalletController;
use App\Http\Controllers\UploadFileController;
use App\Http\Controllers\Admin\Review\ReviewReportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DriverController as AdminDriverController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\VerificationController as AdminDriverVerificationController;
use App\Http\Controllers\Admin\CheckpointStatisticsController;
use App\Http\Controllers\Admin\CheckpointScrapeController;

Route::post('/admin/logout', [AdminAuthController::class, 'logout']);

Route::prefix('admin')->group(function () {
    Route::get('/admins', [AdminController::class, 'index'])->middleware('permission:admin.view');
    Route::post('/admins', [AdminController::class, 'store'])->middleware('permission:admin.create');
    Route::get('/admins/{id}', [AdminController::class, 'show'])->middleware('permission:admin.view');
    Route::put('/admins/{id}', [AdminController::class, 'update'])->middleware('permission:admin.update');
    Route::delete('/admins/{id}', [AdminController::class, 'destroy'])->middleware('permission:admin.delete');

    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:role.view');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:role.create');
    Route::get('/roles/{id}', [RoleController::class, 'show'])->middleware('permission:role.view');
    Route::put('/roles/{id}', [RoleController::class, 'update'])->middleware('permission:role.update');
    Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->middleware('permission:role.delete');
    Route::get('/roles/{id}/permissions', [RoleController::class, 'getRolePermissions'])->middleware('permission:role.view');
    Route::post('/roles/{id}/permissions', [RoleController::class, 'assignPermissions'])->middleware('permission:role.update');

    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('permission:permission.view');
    Route::post('/permissions', [PermissionController::class, 'store'])->middleware('permission:role.create');
    Route::get('/permissions/{id}', [PermissionController::class, 'show'])->middleware('permission:permission.view');

    // Assign/revoke roles for carrier/client actors (driver has no role system).
    Route::get('/actors/{type}/{id}/roles', [ActorRoleController::class, 'index'])->middleware('permission:role.view');
    Route::post('/actors/{type}/{id}/roles', [ActorRoleController::class, 'store'])->middleware('permission:role.update');
    Route::delete('/actors/{type}/{id}/roles/{role}', [ActorRoleController::class, 'destroy'])->middleware('permission:role.update');

    Route::get('/actors/{type}/{id}/wallet', [WalletController::class, 'show']);
    Route::post('/actors/{type}/{id}/wallet/top-up', [WalletController::class, 'topUp']);
    Route::post('/actors/{type}/{id}/wallet/debit', [WalletController::class, 'debit']);

    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index']);

    // One's own profile: every signed-in admin, whatever their role.
    Route::get('/profile', [AdminProfileController::class, 'index']);
    Route::put('/profile', [AdminProfileController::class, 'update']);
    Route::post('/profile/avatar', [AdminProfileController::class, 'updateAvatar']);
    Route::delete('/profile/avatar', [AdminProfileController::class, 'destroyAvatar']);

    Route::get('/driver-location/{id}', [DriverTrackingController::class, 'getLatestLocationById'])->middleware('permission:driver.view');
    Route::get('/all-drivers', [AdminDriverController::class, 'index'])->middleware('permission:driver.view');

    Route::post('/upload-files', [UploadFileController::class, 'adminStore']);
    Route::get('/upload-files', [UploadFileController::class, 'adminIndex']);
    Route::delete('/upload-file/{id}', [UploadFileController::class, 'adminDestroy']);

    // Admin panel "Users" section: list, counts, one driver, one document file.
    Route::get('/drivers', [AdminDriverListController::class, 'index'])->middleware('permission:driver.view|driver-verify.view');
    Route::get('/drivers/statistics', [AdminDriverListController::class, 'stats'])->middleware('permission:driver.view|driver-verify.view');
    Route::get('/drivers/locations', [AdminDriverListController::class, 'locations'])->middleware('permission:driver.view');
    Route::get('/drivers/{driverId}', [AdminDriverListController::class, 'show'])->whereNumber('driverId')->middleware('permission:driver.view|driver-verify.view');
    Route::get('/drivers/{driverId}/documents/{fileId}', [AdminDriverListController::class, 'document'])->whereNumber(['driverId', 'fileId'])->middleware('permission:driver.view|driver-verify.view');

    Route::get('/driver-verify', [AdminDriverVerificationController::class, 'index'])->middleware('permission:driver-verify.view');
    Route::get('/driver-verify/statistics', [AdminDriverVerificationController::class, 'statistics'])->middleware('permission:driver-verify.view');
    Route::get('/driver-verify/{driverId}', [AdminDriverVerificationController::class, 'show'])->whereNumber('driverId')->middleware('permission:driver-verify.view');
    Route::post('/drivers/{driverId}/approve-documents', [AdminDriverVerificationController::class, 'approveDriverDocuments'])->middleware('permission:driver-verify.approve');
    Route::post('/drivers/{driverId}/incomplete', [AdminDriverVerificationController::class, 'inCompletedDriver'])->middleware('permission:driver-verify.approve');
    Route::post('/drivers/{driverId}/cancelled-documents', [AdminDriverVerificationController::class, 'rejectDriverDocuments'])->middleware('permission:driver-verify.reject');

    Route::put('/service-pricings/{id}', [AdminServiceController::class, 'update'])->middleware('permission:service-pricing.update');
    Route::get('/services-pricings', [AdminServiceController::class, 'index'])->middleware('permission:service-pricing.view');
    Route::get('/service-pricings/search/{serviceKey}', [AdminServiceController::class, 'search'])->middleware('permission:service-pricing.view');
    Route::get('/service-pricings/{id}', [AdminServiceController::class, 'show'])->middleware('permission:service-pricing.view');

    Route::post('/checkpoints/scrape', [CheckpointScrapeController::class, 'trigger']);

    /*
    |----------------------------------------------------------------------
    | Review moderation — complaints that a review is unfair, false or
    | abusive. Upholding one hides the review, which also drops it out of
    | the reviewee's rating average; dismissing leaves it standing.
    |----------------------------------------------------------------------
    */
    Route::get('/review-reports', [ReviewReportController::class, 'index'])->middleware('permission:review.view');
    Route::get('/review-reports/{reportId}', [ReviewReportController::class, 'show'])->middleware('permission:review.view');
    Route::post('/review-reports/{reportId}/resolve', [ReviewReportController::class, 'resolve'])->middleware('permission:review.moderate');

});

Route::get('/drivers-locations', [DriverTrackingController::class, 'getAllDriversLatestLocations'])->middleware('permission:driver.view');
Route::get('/driver-location/{driverId}', [DriverTrackingController::class, 'getLatestLocationByDriverId'])->middleware('permission:driver.view');
Route::get('/download/{service}/{id}', [AdminServiceController::class, 'download'])->middleware('permission:service-pricing.view');

