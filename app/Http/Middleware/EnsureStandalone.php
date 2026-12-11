<?php

namespace App\Http\Middleware;

use App\Support\Split\Standalone;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A change only IziCarrier's own admins make when it runs standalone:
 * connected to IziDriver, carriers are approved and given their pages and
 * packages by IziDriver's admins (project-split-plan.md §11), so IziCarrier's
 * admin panel only shows them.
 */
class EnsureStandalone
{
    public const ALIAS = 'standalone';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Standalone::active()) {
            return response()->json([
                'success' => false,
                'code' => 'managed_by_izidriver',
                'message' => ['key' => 'carrier_admin.managed_by_izidriver', 'params' => []],
            ], 403);
        }

        return $next($request);
    }
}
