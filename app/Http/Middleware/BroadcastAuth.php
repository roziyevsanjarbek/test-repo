<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BroadcastAuth
{
    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle($request, Closure $next)
    {
        if (auth('driver')->check()) {
            auth()->shouldUse('driver');
            return $next($request);
        }

        if (auth('admin')->check()) {
            auth()->shouldUse('admin');
            return $next($request);
        }

        return response()->json(['message' => 'Unauthenticated'], 401);
    }
}
