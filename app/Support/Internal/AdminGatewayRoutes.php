<?php

namespace App\Support\Internal;

use Illuminate\Routing\Route;

/**
 * The admin panel's endpoints whose data lives in IziCarrier: carriers,
 * their pages, packages and wallets, messages to carriers, IziCarrier's
 * landing settings, truck market and review moderation. IziDriver keeps these
 * URLs for its admin panel, checks the admin's token and permission itself
 * and passes the call on to IziCarrier, which serves the same controller
 * under /internal/v1/admin-api/... (routes/internal.php).
 *
 * Path parameters are written as {}, as in DriverGatewayRoutes.
 */
final class AdminGatewayRoutes
{
    public const PREFIX = DriverGatewayRoutes::ADMIN_PREFIX;

    /** @var list<string> "METHOD uri" */
    public const ROUTES = [
        'GET api/admin/carriers',
        'GET api/admin/carriers/statistics',
        'GET api/admin/carriers/{}',
        'GET api/admin/carriers/{}/employees',
        'GET api/admin/carriers/{}/vehicles',
        'GET api/admin/carriers/{}/history',
        'POST api/admin/carriers/{}/approve',
        'POST api/admin/carriers/{}/reject',
        'PATCH api/admin/carriers/{}',
        'DELETE api/admin/carriers/{}',
        'GET api/admin/carriers/{}/access',
        'PUT api/admin/carriers/{}/access',
        'GET api/admin/carriers/{}/access/logs',
        'GET api/admin/carrier-packages',
        'POST api/admin/carrier-packages',
        'PATCH api/admin/carrier-packages/{}',
        'DELETE api/admin/carrier-packages/{}',
        'GET api/admin/truck-listings',
        'GET api/admin/truck-listings/{}',
        'POST api/admin/truck-listings/{}/approve',
        'POST api/admin/truck-listings/{}/reject',
        'POST api/admin/truck-listings/documents/{}/redacted-file',
        'GET api/admin/review-reports',
        'GET api/admin/review-reports/{}',
        'POST api/admin/review-reports/{}/resolve',
        'GET api/admin/wallets/{}/{}',
        'POST api/admin/wallets/{}/{}/top-up',
        'POST api/admin/wallets/{}/{}/debit',
        'POST api/admin/carrier-announcements',
        'GET api/admin/carrier-settings',
        'PUT api/admin/carrier-settings/contacts',
        'PUT api/admin/carrier-settings/store-links',
        'PUT api/admin/carrier-settings/privacy-policy',
    ];

    public static function includes(string $method, string $uri): bool
    {
        static $index = null;
        $index ??= array_fill_keys(self::ROUTES, true);

        return isset($index[strtoupper($method).' '.DriverGatewayRoutes::normalize($uri)]);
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
}
