<?php

namespace App\Support\Split;

use App\Support\Internal\AdminGatewayRoutes;
use App\Support\Internal\DriverGatewayRoutes;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;

/**
 * After the split (tools/split/fork.php) each project keeps the route files
 * whole, but only its own controllers. Once every route is loaded this drops
 * the routes whose controller is not there:
 *
 *  - IziDriver keeps the app's carrier endpoints (DriverGatewayRoutes) and
 *    the admin panel's carrier management (AdminGatewayRoutes): the gateway
 *    forwards them to IziCarrier before any controller is needed (their
 *    action becomes ServedElsewhere, for route:list and a gateway left off);
 *  - IziCarrier (internal.self = izicarrier) also drops its own public copies
 *    of those endpoints: drivers and IziDriver's admins reach them only
 *    through /internal/v1/driver-api and /internal/v1/admin-api. One its own
 *    panel calls too (auth:driver,carrier — transport offers, truck market,
 *    reviews) stays public for the carrier side's guards only.
 *
 * Routes behind a middleware the copy lacks go too (the other project's
 * internal API), unless it is one that only limits the other project's users
 * (STRIPPABLE): that one is taken off and the route stays. The monolith has every class and answers as izidriver:
 * nothing changes.
 */
final class SplitRoutes
{
    /**
     * Middleware of the other project that only limits that project's users:
     * a route both keep (chat) loses it instead of being dropped. `feature:`
     * gates carrier panel pages and lets every other user through.
     */
    private const STRIPPABLE = ['feature'];

    public static function prune(Router $router): void
    {
        $carrier = config('internal.self') === 'izicarrier';
        $kept = new RouteCollection;
        $changed = 0;

        // From the HTTP kernel: in a console run (tests too) the router has no aliases yet.
        $aliases = [...app(HttpKernel::class)->getMiddlewareAliases(), ...$router->getMiddleware()];

        foreach ($router->getRoutes()->getRoutes() as $route) {
            $internal = str_starts_with($route->uri(), 'internal/');
            $gateway = ! $internal && (DriverGatewayRoutes::covers($route) || AdminGatewayRoutes::covers($route));
            $class = self::controllerOf($route);
            $ownController = $class === null || class_exists($class);

            if ($gateway && ! $carrier) {
                // Kept for the gateway only: the forwarding middleware answers
                // first, so neither the controller nor IziCarrier's middleware
                // (feature:…) has to be here.
                $missing = self::missingMiddleware($route, $aliases);
                if (! $ownController || $missing !== []) {
                    $action = $route->getAction();
                    if (! $ownController) {
                        $action['uses'] = $action['controller'] = ServedElsewhere::class.'@__invoke';
                    }
                    $action['middleware'] = array_values(array_diff((array) ($action['middleware'] ?? []), $missing));
                    $route->setAction($action);
                    $changed++;
                }
                $kept->add($route);

                continue;
            }

            if ($gateway && $carrier) {
                $changed++;
                if (! $ownController || ! self::keepForCarrierSide($route)) {
                    continue;
                }
            } elseif (! $ownController) {
                $changed++;

                continue;
            }

            $missing = self::missingMiddleware($route, $aliases);
            $strippable = array_values(array_filter($missing, fn (string $m) => in_array(explode(':', $m, 2)[0], self::STRIPPABLE, true)));
            if ($missing !== $strippable) {
                $changed++;

                continue;
            }
            if ($strippable !== []) {
                $action = $route->getAction();
                $action['middleware'] = array_values(array_diff((array) ($action['middleware'] ?? []), $strippable));
                $route->setAction($action);
                $changed++;
            }

            $kept->add($route);
        }

        if ($changed > 0) {
            $router->setRoutes($kept);
        }
    }

    /** Guards IziCarrier serves on its public routes. */
    private const CARRIER_GUARDS = ['carrier', 'carrier_admin'];

    /**
     * A gateway route IziCarrier's own users call too: its `auth:` keeps only
     * their guards (drivers come through /internal/v1/driver-api). A public
     * route (no `auth:`) stays as it is. False when no carrier-side guard may
     * call it.
     */
    private static function keepForCarrierSide(Route $route): bool
    {
        $action = $route->getAction();
        $middleware = (array) ($action['middleware'] ?? []);
        foreach ($middleware as $i => $entry) {
            if (! is_string($entry) || ! str_starts_with($entry, 'auth:')) {
                continue;
            }
            $guards = array_values(array_intersect(explode(',', substr($entry, 5)), self::CARRIER_GUARDS));
            if ($guards === []) {
                return false;
            }
            $middleware[$i] = 'auth:'.implode(',', $guards);
            $action['middleware'] = $middleware;
            $route->setAction($action);

            return true;
        }

        return true; // public: the truck market's listings
    }

    /**
     * Middleware of the route whose class the copy lacks. A route of the
     * other project can be a closure behind its middleware (IziCarrier's
     * /internal/v1/driver-api/whoami): without that class it is not ours.
     *
     * @param  array<string, class-string>  $aliases
     * @return list<string>
     */
    private static function missingMiddleware(Route $route, array $aliases): array
    {
        $missing = [];
        foreach ($route->middleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }
            $name = explode(':', $middleware, 2)[0];
            $class = $aliases[$name] ?? (str_contains($name, '\\') ? $name : null);
            if (is_string($class) && ! class_exists($class)) {
                $missing[] = $middleware;
            }
        }

        return $missing;
    }

    /** @return class-string|null null for a closure */
    private static function controllerOf(Route $route): ?string
    {
        $uses = $route->getAction('uses');

        return is_string($uses) ? explode('@', $uses)[0] : null;
    }
}
