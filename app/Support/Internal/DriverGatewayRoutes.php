<?php

namespace App\Support\Internal;

use Illuminate\Routing\Route;

/**
 * The driver app's endpoints whose data lives in IziCarrier (the "gateway"
 * rows of docs/architecture/split/mobile-endpoints.md). IziDriver keeps these
 * URLs for the app and passes each call on to IziCarrier, which serves the
 * same controller under /internal/v1/driver-api/... (routes/internal.php).
 *
 * Path parameters are written as {}: the list names endpoints, not route
 * definitions.
 */
final class DriverGatewayRoutes
{
    public const PREFIX = 'driver-api';

    /** The admin gateway: IziDriver's admins in IziCarrier's chats (internal-api.md §3.2). */
    public const ADMIN_PREFIX = 'admin-api';

    /** @var list<string> "METHOD uri" */
    public const ROUTES = [
        'GET api/driver/vacancies',
        'GET api/driver/vacancies/{}',
        'POST api/driver/favorites/vacancies/{}',
        'DELETE api/driver/favorites/vacancies/{}',
        'GET api/driver/applications',
        'POST api/driver/applications/{}/apply',
        'GET api/driver/applications/{}',
        'PUT api/driver/applications/{}',
        'POST api/driver/applications/{}/withdraw',
        'DELETE api/driver/applications/{}',
        'POST api/driver/applications/{}/documents/{}',
        'POST api/driver/applications/{}/offer/accept',
        'POST api/driver/applications/{}/offer/decline',
        'POST api/driver/employers/{}/review',
        'GET api/driver/marketplace/trip-jobs',
        'GET api/driver/marketplace/trip-jobs/{}',
        'POST api/driver/marketplace/trip-jobs/{}/apply',
        'GET api/driver/marketplace/trip-job-applications',
        'GET api/driver/marketplace/trip-job-applications/{}',
        'POST api/driver/marketplace/trip-job-applications/{}/withdraw',
        'GET api/driver/marketplace/assignments',
        'GET api/driver/marketplace/assignments/{}',
        'POST api/driver/marketplace/assignments/{}/confirm',
        'POST api/driver/marketplace/assignments/{}/status',
        'GET api/driver/marketplace/assignments/{}/tracking',
        'POST api/driver/marketplace/location',
        'POST api/driver/marketplace/assignments/{}/review',
        'GET api/driver/saved-searches',
        'POST api/driver/saved-searches',
        'GET api/driver/saved-searches/{}',
        'PUT api/driver/saved-searches/{}',
        'PATCH api/driver/saved-searches/{}',
        'POST api/driver/saved-searches/{}/toggle',
        'DELETE api/driver/saved-searches/{}',
        'GET api/driver/truck-listings',
        'POST api/driver/truck-listings',
        'GET api/driver/truck-listings/{}',
        'PATCH api/driver/truck-listings/{}',
        'DELETE api/driver/truck-listings/{}',
        'POST api/driver/truck-listings/{}/publish',
        'POST api/driver/truck-listings/{}/sold',
        'POST api/driver/truck-listings/{}/archive',
        'PUT api/driver/truck-listings/{}/engine',
        'PUT api/driver/truck-listings/{}/transmission',
        'PUT api/driver/truck-listings/{}/axle',
        'PUT api/driver/truck-listings/{}/brakes',
        'PUT api/driver/truck-listings/{}/electronics',
        'PUT api/driver/truck-listings/{}/fuel-system',
        'PUT api/driver/truck-listings/{}/cabin',
        'PUT api/driver/truck-listings/{}/accident-history',
        'GET api/driver/truck-listings/{}/tires',
        'POST api/driver/truck-listings/{}/tires',
        'DELETE api/driver/truck-listings/{}/tires/{}',
        'GET api/driver/truck-listings/{}/suspension-components',
        'POST api/driver/truck-listings/{}/suspension-components',
        'DELETE api/driver/truck-listings/{}/suspension-components/{}',
        'GET api/driver/truck-listings/{}/maintenance-records',
        'POST api/driver/truck-listings/{}/maintenance-records',
        'DELETE api/driver/truck-listings/{}/maintenance-records/{}',
        'GET api/driver/truck-listings/{}/defects',
        'POST api/driver/truck-listings/{}/defects',
        'DELETE api/driver/truck-listings/{}/defects/{}',
        'GET api/driver/truck-listings/{}/media',
        'POST api/driver/truck-listings/{}/media',
        'DELETE api/driver/truck-listings/{}/media/{}',
        'GET api/driver/truck-listings/{}/documents',
        'POST api/driver/truck-listings/{}/documents',
        'DELETE api/driver/truck-listings/{}/documents/{}',
        'GET api/truck-listings',
        'GET api/truck-listings/{}',
        'GET api/truck-listings/{}/similar',
        'GET api/reviews',
        'GET api/reviews/mine',
        'GET api/reviews/mine/summary',
        'POST api/reviews/{}/reply',
        'POST api/reviews/{}/report',
        'GET api/transport-offers',
        'POST api/transport-offers',
        'GET api/transport-offers/{}',
        'PUT api/transport-offers/{}',
        'PATCH api/transport-offers/{}',
        'DELETE api/transport-offers/{}',
        'GET api/transport-offers/browse',
        'GET api/transport-offers/browse/map',
        'GET api/transport-offers/browse/{}',
        'POST api/transport-offers/{}/contact',
        'GET api/transport-offer-requests',
        'POST api/transport-offer-requests/{}/accept',
        'POST api/transport-offer-requests/{}/reject',
        'POST api/transport-offer-requests/{}/complete',
        'POST api/transport-offer-requests/{}/reviews',
    ];

    public static function includes(string $method, string $uri): bool
    {
        static $index = null;
        $index ??= array_fill_keys(self::ROUTES, true);

        return isset($index[strtoupper($method).' '.self::normalize($uri)]);
    }

    public static function covers(Route $route): bool
    {
        foreach ($route->methods() as $method) {
            if ($method !== 'HEAD' && self::includes($method, $route->uri())) {
                return true;
            }
        }

        return false;
    }

    /** api/driver/vacancies/{vacancy} → api/driver/vacancies/{} */
    public static function normalize(string $uri): string
    {
        return preg_replace('/\{[^}]*\}/', '{}', trim($uri, '/'));
    }

    /** The internal path for a public one: api/driver/vacancies → driver-api/driver/vacancies */
    public static function internalUri(string $publicUri): string
    {
        return self::PREFIX.'/'.preg_replace('#^api/#', '', trim($publicUri, '/'));
    }

    /** And back: driver-api/driver/vacancies → api/driver/vacancies */
    public static function publicUri(string $internalUri): string
    {
        return 'api/'.preg_replace('#^'.self::PREFIX.'/#', '', trim($internalUri, '/'));
    }
}
