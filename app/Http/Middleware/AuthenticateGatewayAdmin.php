<?php

namespace App\Http\Middleware;

use App\Domain\Carrier\Access\AdminProfile;
use App\Support\Internal\InternalSignature;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * IziCarrier side of the admin gateway (/internal/v1/admin-api/...): the
 * IziDriver admin named in the signed X-Admin-Id becomes the `admin` guard's
 * user (as an AdminProfile). Links point at the public address the panel
 * called (X-Gateway-Base, else APP_URL). Runs after internal.signed.
 */
class AuthenticateGatewayAdmin
{
    public const PREFIX = 'admin-api';

    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header(InternalSignature::ADMIN_ID);
        $name = $request->header(InternalSignature::ADMIN_NAME);
        $admin = ctype_digit((string) $id) ? AdminProfile::seen((int) $id, $name === null ? null : rawurldecode($name)) : null;
        if (! $admin) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        Auth::guard('admin')->setUser($admin);
        Auth::shouldUse('admin');

        $base = rtrim((string) ($request->header(InternalSignature::GATEWAY_BASE) ?: config('app.url')), '/');
        $publicPath = 'api/'.preg_replace('#^internal/v1/'.self::PREFIX.'/#', '', $request->path());
        URL::forceRootUrl($base);
        Paginator::currentPathResolver(fn () => $base.'/'.$publicPath);

        try {
            return $next($request);
        } finally {
            URL::forceRootUrl(null);
            Paginator::currentPathResolver(fn () => app('request')->url());
        }
    }
}
