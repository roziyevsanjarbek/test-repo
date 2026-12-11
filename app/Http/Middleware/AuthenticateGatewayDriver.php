<?php

namespace App\Http\Middleware;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Support\Internal\DriverGatewayRoutes;
use App\Support\Internal\InternalSignature;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * IziCarrier side of the driver gateway (/internal/v1/driver-api/...).
 *
 * - IziDriver has already checked the driver's token and names the driver in
 *   the signed X-Driver-Id header. That driver becomes the `driver` guard's
 *   user (as a DriverProfile), so carrier code keeps calling auth('driver') /
 *   DriverProfile::current() unchanged. `gateway.driver:optional` is for the
 *   public endpoints: no header, no user.
 * - Links in the answer (pagination, url()) point at the public address the
 *   app called — X-Gateway-Base, else APP_URL — not at the internal one.
 *
 * Runs after internal.signed: the headers are trusted only because the whole
 * request is signed.
 */
class AuthenticateGatewayDriver
{
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $id = $request->header(InternalSignature::DRIVER_ID);

        if ($id !== null || $mode !== 'optional') {
            $driver = ctype_digit((string) $id) ? DriverProfile::findOrFetch((int) $id) : null;
            if (! $driver) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            Auth::guard('driver')->setUser($driver);
            Auth::shouldUse('driver');
        }

        $base = rtrim((string) ($request->header(InternalSignature::GATEWAY_BASE) ?: config('app.url')), '/');
        $publicPath = DriverGatewayRoutes::publicUri(preg_replace('#^internal/v1/#', '', $request->path()));
        URL::forceRootUrl($base);
        Paginator::currentPathResolver(fn () => $base.'/'.$publicPath);

        try {
            return $next($request);
        } finally {
            // Back to Laravel's defaults, so nothing leaks into a later request
            // handled by the same process (tests, queue workers, Octane).
            URL::forceRootUrl(null);
            Paginator::currentPathResolver(fn () => app('request')->url());
        }
    }
}
