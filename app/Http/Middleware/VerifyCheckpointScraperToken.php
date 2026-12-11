<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyCheckpointScraperToken
{
    public function handle(Request $request, Closure $next)
    {
        $expected = config('services.checkpoint_scraper.api_key');

        if (empty($expected) || !hash_equals($expected, (string) $request->header('X-API-KEY'))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        return $next($request);
    }
}
