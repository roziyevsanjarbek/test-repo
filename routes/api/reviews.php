<?php

use App\Http\Controllers\Api\Review\MyReviewsController;
use App\Http\Controllers\Api\Review\ReviewInteractionController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reviews — feature-agnostic
|--------------------------------------------------------------------------
| Listing works for any reviewee type (driver, carrier, admin) and
| any feature that created the review. Replying and reporting are about the
| actor's relationship to one review rather than which app they use, so all
| three actor guards share the same routes and the Actions decide who may do
| what.
*/
Route::middleware(['auth:driver,carrier,admin', 'feature:reviews'])
    ->get('reviews', [ReviewController::class, 'index']);

Route::middleware(['auth:driver,carrier', 'feature:reviews'])->name('reviews.')->group(function () {
    // The caller's own reviews page: ?direction=received|given, plus its numbers.
    Route::get('reviews/mine', [MyReviewsController::class, 'index'])->name('mine');
    Route::get('reviews/mine/summary', [MyReviewsController::class, 'summary'])->name('mine.summary');

    // The reviewed party's right of response — one reply per review.
    Route::post('reviews/{reviewId}/reply', [ReviewInteractionController::class, 'reply'])->name('reply');

    // Either party may complain the review is unfair. Filing does not hide
    // it; an admin's verdict does (Admin\Review\ReviewReportController).
    Route::post('reviews/{reviewId}/report', [ReviewInteractionController::class, 'report'])->name('report');
});
