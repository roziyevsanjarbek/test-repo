<?php

use App\Http\Controllers\Admin\BakatKazavtajuliController as AdminBakatKazavtajuliController;
use App\Http\Controllers\Admin\GuaranteeController as AdminGuaranteeController;
use App\Http\Controllers\Admin\InsuranceController as AdminInsuranceController;
use App\Http\Controllers\Admin\KazEpiController as AdminKazEpiController;
use App\Http\Controllers\Admin\QueueController as AdminQueueController;
use App\Http\Controllers\Admin\RussiaQueueController as AdminRussiaQueueController;
use App\Http\Controllers\Admin\UzepiController as AdminUzepiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:admin')->prefix('admin')->group(function () {

    // Queue
    Route::get('/queue', [AdminQueueController::class, 'index'])->middleware('permission:queue.view');
    Route::get('/queue/statistics', [AdminQueueController::class, 'statistics'])->middleware('permission:queue.view');
    Route::get('/queue/approved-history', [AdminQueueController::class, 'approvedHistory'])->middleware('permission:queue.view');
    Route::get('/queue/rejected-history', [AdminQueueController::class, 'rejectedHistory'])->middleware('permission:queue.view');
    Route::get('/queue/{queueId}', [AdminQueueController::class, 'show'])->middleware('permission:queue.view');
    Route::get('/queue-files/{fileId}/download', [AdminQueueController::class, 'fileDownload'])->middleware('permission:queue.view');
    Route::post('/queue/{queueId}/waiting-payment', [AdminQueueController::class, 'WaitingPaymentQueue'])->middleware('permission:queue.approve');
    Route::post('/queue/{queueId}/approve-payment', [AdminQueueController::class, 'approvePayment'])->middleware('permission:queue.approve');
    Route::post('/queue/{queueId}/approve', [AdminQueueController::class, 'approveQueueWithFile'])->middleware('permission:queue.approve');
    Route::post('/queue/{queueId}/cancelled', [AdminQueueController::class, 'cancelledQueue'])->middleware('permission:queue.reject');
    Route::post('/queue/{queueId}/reject-payment', [AdminQueueController::class, 'rejectPayment'])->middleware('permission:queue.reject');
    Route::post('/queue/{queueId}/reject', [AdminQueueController::class, 'rejectQueue'])->middleware('permission:queue.reject');

    // KazEpi
    Route::post('/kazepi/{kazEpiId}/waiting-payment', [AdminKazEpiController::class, 'WaitingPaymentKaziEpi'])->middleware('permission:kazepi.approve');
    Route::post('/kazepi/{kazEpiId}/cancelled', [AdminKazEpiController::class, 'cancelledKaziEpi'])->middleware('permission:kazepi.reject');
    Route::post('/kazepi/{kazEpiId}/approve-payment', [AdminKazEpiController::class, 'approvePayment'])->middleware('permission:kazepi.approve');
    Route::post('/kazepi/{kazEpiId}/reject-payment', [AdminKazEpiController::class, 'rejectPayment'])->middleware('permission:kazepi.reject');
    Route::post('/kazepi/{kazEpiId}/approve', [AdminKazEpiController::class, 'approveKazEpiWithFile'])->middleware('permission:kazepi.approve');
    Route::post('/kazepi/{kazEpiId}/reject', [AdminKazEpiController::class, 'rejectKazEpi'])->middleware('permission:kazepi.reject');
    Route::get('/kazepi', [AdminKazEpiController::class, 'index'])->middleware('permission:kazepi.view');
    Route::get('/kazepi/statistics', [AdminKazEpiController::class, 'statistics'])->middleware('permission:kazepi.view');
    Route::get('/kazepi/approved-history', [AdminKazEpiController::class, 'approvedHistory'])->middleware('permission:kazepi.view');
    Route::get('/kazepi/rejected-history', [AdminKazEpiController::class, 'rejectedHistory'])->middleware('permission:kazepi.view');
    Route::get('/kazepi-files/{fileId}/download', [AdminKazEpiController::class, 'fileDownload'])->middleware('permission:kazepi.view');

    // Uzepi
    Route::post('/uzepi/{uzepiId}/waiting-payment', [AdminUzepiController::class, 'waitingPayment'])->middleware('permission:uzepi.approve');
    Route::post('/uzepi/{uzepiId}/cancelled', [AdminUzepiController::class, 'cancelled'])->middleware('permission:uzepi.reject');
    Route::post('/uzepi/{uzepiId}/approve-payment', [AdminUzepiController::class, 'approvePayment'])->middleware('permission:uzepi.approve');
    Route::post('/uzepi/{uzepiId}/reject-payment', [AdminUzepiController::class, 'rejectPayment'])->middleware('permission:uzepi.reject');
    Route::post('/uzepi/{uzepiId}/approve', [AdminUzepiController::class, 'approve'])->middleware('permission:uzepi.approve');
    Route::post('/uzepi/{uzepiId}/reject', [AdminUzepiController::class, 'reject'])->middleware('permission:uzepi.reject');
    Route::get('/uzepi', [AdminUzepiController::class, 'index'])->middleware('permission:uzepi.view');
    Route::get('/uzepi/statistics', [AdminUzepiController::class, 'statistics'])->middleware('permission:uzepi.view');
    Route::get('/uzepi/approved-history', [AdminUzepiController::class, 'approvedHistory'])->middleware('permission:uzepi.view');
    Route::get('/uzepi/rejected-history', [AdminUzepiController::class, 'rejectedHistory'])->middleware('permission:uzepi.view');

    // Russia queue
    Route::post('/russia-queue/{russiaQueueId}/approve-payment', [AdminRussiaQueueController::class, 'approvedPayment'])->middleware('permission:russia-queue.approve');
    Route::post('/russia-queue/{russiaQueueId}/reject-payment', [AdminRussiaQueueController::class, 'rejectedPayment'])->middleware('permission:russia-queue.reject');
    Route::post('/russia-queue/{russiaQueueId}/approve', [AdminRussiaQueueController::class, 'approve'])->middleware('permission:russia-queue.approve');
    Route::post('/russia-queue/{russiaQueueId}/reject', [AdminRussiaQueueController::class, 'reject'])->middleware('permission:russia-queue.reject');
    Route::get('/russia-queue', [AdminRussiaQueueController::class, 'index'])->middleware('permission:russia-queue.view');
    Route::get('/russia-queue/statistics', [AdminRussiaQueueController::class, 'statistics'])->middleware('permission:russia-queue.view');
    Route::get('/russia-queue/approved-history', [AdminRussiaQueueController::class, 'approvedHistory'])->middleware('permission:russia-queue.view');
    Route::get('/russia-queue/rejected-history', [AdminRussiaQueueController::class, 'rejectedHistory'])->middleware('permission:russia-queue.view');

    // Insurance
    Route::post('/insurance/{insuranceId}/approve-payment', [AdminInsuranceController::class, 'approvePayment'])->middleware('permission:insurance.approve');
    Route::post('/insurance/{insuranceId}/reject-payment', [AdminInsuranceController::class, 'rejectPayment'])->middleware('permission:insurance.reject');
    Route::post('/insurance/{insuranceId}/approve', [AdminInsuranceController::class, 'approve'])->middleware('permission:insurance.approve');
    Route::post('/insurance/{insuranceId}/reject', [AdminInsuranceController::class, 'reject'])->middleware('permission:insurance.reject');
    Route::get('/insurance', [AdminInsuranceController::class, 'index'])->middleware('permission:insurance.view');
    Route::get('/insurance/statistics', [AdminInsuranceController::class, 'statistics'])->middleware('permission:insurance.view');
    Route::get('/insurance/approved-history', [AdminInsuranceController::class, 'approvedHistory'])->middleware('permission:insurance.view');
    Route::get('/insurance/rejected-history', [AdminInsuranceController::class, 'rejectedHistory'])->middleware('permission:insurance.view');

    // Guarantee
    Route::get('/guarantee', [AdminGuaranteeController::class, 'index'])->middleware('permission:guarantee.view');
    Route::get('/guarantee/statistics', [AdminGuaranteeController::class, 'statistics'])->middleware('permission:guarantee.view');
    Route::get('/guarantee/approved-history', [AdminGuaranteeController::class, 'approvedHistory'])->middleware('permission:guarantee.view');
    Route::get('/guarantee/rejected-history', [AdminGuaranteeController::class, 'rejectedHistory'])->middleware('permission:guarantee.view');
    Route::post('/guarantee/{guaranteeId}/waiting-payment', [AdminGuaranteeController::class, 'WaitingPaymentGuarantee'])->middleware('permission:guarantee.approve');
    Route::post('/guarantee/{guaranteeId}/cancelled', [AdminGuaranteeController::class, 'cancelledGuarantee'])->middleware('permission:guarantee.reject');
    Route::post('/guarantee/{guaranteeId}/approve-payment', [AdminGuaranteeController::class, 'approvePayment'])->middleware('permission:guarantee.approve');
    Route::post('/guarantee/{guaranteeId}/reject-payment', [AdminGuaranteeController::class, 'rejectPayment'])->middleware('permission:guarantee.reject');
    Route::post('/guarantee/{guaranteeId}/approve', [AdminGuaranteeController::class, 'approveGuaranteeWithFile'])->middleware('permission:guarantee.approve');
    Route::post('/guarantee/{guaranteeId}/reject', [AdminGuaranteeController::class, 'rejectGuarantee'])->middleware('permission:guarantee.reject');

    // Bakat-Kazavtajuli
    Route::get('/bakat-kazavtajuli', [AdminBakatKazavtajuliController::class, 'index'])->middleware('permission:bakat-kazavajuli.view');
    Route::get('/bakat-kazavtajuli/statistics', [AdminBakatKazavtajuliController::class, 'statistics'])->middleware('permission:bakat-kazavajuli.view');
    Route::get('/bakat-kazavtajuli/approved-history', [AdminBakatKazavtajuliController::class, 'approvedHistory'])->middleware('permission:bakat-kazavajuli.view');
    Route::get('/bakat-kazavtajuli/rejected-history', [AdminBakatKazavtajuliController::class, 'rejectedHistory'])->middleware('permission:bakat-kazavajuli.view');
    Route::post('/bakat-kazavtajuli/{batKaziId}/waiting-payment', [AdminBakatKazavtajuliController::class, 'waitingPayment'])->middleware('permission:bakat-kazavajuli.approve');
    Route::post('/bakat-kazavtajuli/{batKaziId}/cancelled', [AdminBakatKazavtajuliController::class, 'cancelled'])->middleware('permission:bakat-kazavajuli.reject');
    Route::post('/bakat-kazavtajuli/{batKaziId}/approve-payment', [AdminBakatKazavtajuliController::class, 'approvePayment'])->middleware('permission:bakat-kazavajuli.approve');
    Route::post('/bakat-kazavtajuli/{batKaziId}/reject-payment', [AdminBakatKazavtajuliController::class, 'rejectPayment'])->middleware('permission:bakat-kazavajuli.reject');
    Route::post('/bakat-kazavtajuli/{batKaziId}/approve', [AdminBakatKazavtajuliController::class, 'approve'])->middleware('permission:bakat-kazavajuli.approve');
    Route::post('/bakat-kazavtajuli/{batKaziId}/reject', [AdminBakatKazavtajuliController::class, 'reject'])->middleware('permission:bakat-kazavajuli.reject');
});
