<?php
// routes/api/broadcasting.php

use App\Support\Split\Standalone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/broadcasting/auth', function (Request $request) {

    \Log::info('Broadcasting auth so\'rovi', [
        'admin_check' => auth('admin')->check(),
        'driver_check' => auth('driver')->check(),
        'carrier_check' => auth('carrier')->check(),
        'channel_name' => $request->input('channel_name'),
    ]);

    if (auth('admin')->check()) {
        auth()->shouldUse('admin');
        return Broadcast::auth($request);
    }

    if ($request->bearerToken()) {
        // Standalone IziCarrier's own admins listen to their support chats too.
        $guards = Standalone::active() ? ['driver', 'carrier', 'carrier_admin'] : ['driver', 'carrier'];

        foreach ($guards as $guard) {
            if (auth($guard)->check()) {
                auth()->shouldUse($guard);
                return Broadcast::auth($request);
            }
        }
    }

    return response()->json(['message' => 'Unauthenticated'], 401);
});
