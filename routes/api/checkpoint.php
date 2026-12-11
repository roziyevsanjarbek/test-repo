<?php

use App\Http\Controllers\Admin\CheckpointStatisticsController;
use App\Http\Controllers\Checkpoint\QueueRecordController;
use Illuminate\Support\Facades\Route;

Route::post('/checkpoints/queue-records', [QueueRecordController::class, 'store'])
    ->middleware('scraper.auth');
Route::get('/checkpoints/statistics', [CheckpointStatisticsController::class, 'statistics']);
