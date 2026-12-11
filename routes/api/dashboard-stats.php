<?php

use App\Http\Controllers\Api\Shared\DashboardStatsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public web dashboard — cross-domain summary stats (no auth)
|--------------------------------------------------------------------------
*/
Route::get('dashboard/stats', [DashboardStatsController::class, 'index'])->name('dashboard.stats');
