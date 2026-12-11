<?php

namespace App\Http\Middleware;

use App\Domain\Carrier\Access\CarrierFeature;
use App\Domain\Carrier\Models\Carrier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `feature:vacancies` — a carrier gets 403 on a page its package or its own
 * settings leave out. Drivers and admins on shared routes are let through:
 * the check is about which carrier panel pages were sold, nothing else.
 *
 * Several features mean "any of them": `feature:vehicles,trip_jobs` on the
 * vehicle list, because the trip job form picks a vehicle from it.
 */
class EnsureCarrierFeature
{
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        foreach ($features as $feature) {
            if (CarrierFeature::tryFrom($feature) === null) {
                throw new \InvalidArgumentException("Unknown carrier feature [{$feature}].");
            }
        }
        $feature = $features[0];

        $user = $request->user();

        if ($user instanceof Carrier && ! array_filter($features, fn (string $f) => $user->hasFeature($f))) {
            return response()->json([
                'success' => false,
                'message' => [
                    'key' => 'carrier.feature_disabled',
                    'params' => ['feature' => $feature],
                ],
                'code' => 'feature_disabled',
                'feature' => $feature,
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
