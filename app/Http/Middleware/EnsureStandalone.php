<?php

namespace App\Http\Middleware;

use App\Support\Split\Standalone;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * IziCarrier's own admin panel works only when IziCarrier runs standalone.
 * Connected to IziDriver (and in the monolith), IziDriver's admins do the
 * carrier team's work in their own panel through the admin gateway
 * (AdminGatewayRoutes), so every route of the panel, login included,
 * answers 403 carrier_admin_closed.
 */
class EnsureStandalone
{
    public const ALIAS = 'standalone';

    public const PANEL_CLOSED = 'carrier_admin_closed';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Standalone::active()) {
            return response()->json([
                'success' => false,
                'code' => self::PANEL_CLOSED,
                'message' => ['key' => 'response.carrier_admin.panel_closed', 'params' => []],
            ], 403);
        }

        return $next($request);
    }
}
