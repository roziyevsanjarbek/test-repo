<?php

use App\Http\Controllers\Chat\ChatController;

Route::middleware(['auth:driver,admin,carrier', 'throttle:chat', 'feature:chat'])
    ->prefix('chat')
    ->controller(ChatController::class)
    ->group(function () {

        Route::get('search', 'globalSearch');
        Route::get('unread-stats', 'unreadStats');
        Route::post('support', 'support');

        Route::prefix('conversations')->group(function () {
            Route::get('/', 'index');
            Route::post('private', 'storePrivate');
            Route::post('group', 'storeGroup');

            Route::prefix('{conversation}')->group(function () {
                Route::post('/participants', 'addParticipant');
                Route::delete('/participants', 'removeParticipant');
                Route::get('/', 'show');
                Route::post('messages', 'sendMessage');
                Route::post('read', 'markAsRead');
                Route::get('search', 'searchInConversation');
                Route::post('mute', 'mute');
                Route::post('unmute', 'unmute');
                Route::post('pin', 'pin');
                Route::post('unpin', 'unpin');
            });
        });

        Route::prefix('messages')->group(function () {
            Route::put('{message}', 'updateMessage');
            Route::delete('{message}', 'destroyMessage');
        });
    });
