<?php

namespace Tests\Feature\Split;

use App\Support\Internal\AdminGatewayRoutes;
use App\Support\Internal\DriverGatewayRoutes;
use App\Support\Split\ServedElsewhere;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Support\Architecture\FrontendGraph;
use Tests\TestCase;

/**
 * Every API call a panel of this copy's frontend makes is answered by this
 * copy's backend: by its own controller, or forwarded by a gateway (IziDriver
 * passes the admin's carrier management on to IziCarrier). Runs in the
 * monolith (all panels) and in each fork of tools/split/fork.php (its own),
 * so a route the split lost shows up here, not in the browser.
 */
class PanelEndpointsTest extends TestCase
{
    /** The panel file of each role in frontend/src/router/panels. */
    private const PANEL_OF_ROLE = ['admin' => 'admin', 'carrier' => 'carrier', 'carrier_admin' => 'carrier-admin'];

    /**
     * What a shared client's `${…}` stands for in each panel: the chat
     * (api/chat.ts) and the carrier desk (api/carrierDesk.ts) live under the
     * panel's own prefix for IziCarrier's admins.
     */
    private const SHARED_BASE = [
        'admin' => ['${base}' => '/chat', '${prefix}' => '/admin', '${carriers}' => '/admin/carriers'],
        'carrier' => ['${base}' => '/chat', '${prefix}' => '/carrier', '${carriers}' => '/carrier/carriers'],
        'carrier_admin' => ['${base}' => '/carrier-admin/chat', '${prefix}' => '/carrier-admin', '${carriers}' => '/carrier-admin/carriers'],
    ];

    /**
     * Calls a shared client has that this panel never makes: IziCarrier's
     * admins have no notification inbox (the store skips it) and never open a
     * chat of their own — they answer carriers' support tickets.
     */
    private const NEVER_CALLED = [
        'carrier_admin' => [
            'GET /api/carrier_admin/notifications',
            'GET /api/carrier_admin/notifications/undercount',
            'GET /api/carrier_admin/notifications/{}',
            'PUT /api/carrier_admin/notifications/{}',
            'POST /api/carrier_admin/notifications/mark-all-as-read',
            'POST /api/carrier-admin/chat/support',
            'POST /api/carrier-admin/chat/conversations/private',
        ],
    ];

    public function test_every_call_of_the_panels_is_served_here(): void
    {
        $graph = FrontendGraph::load();
        $roles = array_keys(array_intersect(self::PANEL_OF_ROLE, $graph->panels()));
        if ($roles === []) {
            $this->markTestSkipped('No panel in this copy.');
        }

        $calls = [];
        foreach ($roles as $role) {
            foreach (array_keys($graph->reach([self::PANEL_OF_ROLE[$role]])) as $file) {
                if (str_starts_with($file, 'api/') || str_starts_with($file, 'realtime/')) {
                    foreach ($this->callsIn(base_path('frontend/src/'.$file), $role) as $call) {
                        $calls[$call] = true;
                    }
                }
            }
        }
        $this->assertGreaterThan(20, count($calls), 'the parser found the calls');

        $routes = array_filter(Route::getRoutes()->getRoutes(), fn (LaravelRoute $r) => str_starts_with($r->uri(), 'api/'));
        $unserved = [];
        foreach (array_keys($calls) as $call) {
            [$method, $path] = explode(' ', $call, 2);
            $route = $this->find($routes, $method, $path);
            if ($route === null) {
                $unserved[] = "{$call} (no route)";
            } elseif (! $this->served($route)) {
                $unserved[] = "{$call} (controller not here, not forwarded)";
            }
        }

        sort($unserved);
        $this->assertSame([], $unserved);
    }

    /** The same for the driver app (the endpoints of the golden tests): IziDriver answers them all. */
    public function test_every_mobile_endpoint_is_served_by_izidriver(): void
    {
        if ($this->isIziCarrier()) {
            $this->markTestSkipped('The driver app talks to IziDriver only.');
        }

        $routes = array_filter(Route::getRoutes()->getRoutes(), fn (LaravelRoute $r) => str_starts_with($r->uri(), 'api/'));
        $endpoints = array_keys(json_decode((string) file_get_contents(base_path('tests/Golden/mobile-api.json')), true));
        $this->assertGreaterThan(50, count($endpoints));

        $unserved = [];
        foreach ($endpoints as $endpoint) {
            [$method, $path] = explode(' ', $endpoint, 2);
            $route = $this->find($routes, $method, '/api/'.preg_replace('~\{[^}]*\}~', '{}', $path));
            if ($route === null || ! $this->served($route)) {
                $unserved[] = $endpoint;
            }
        }

        $this->assertSame([], $unserved);
    }

    /**
     * "METHOD /api/path" of every call in a frontend API file made by $role's
     * client; a ${…} part becomes {}.
     *
     * @return list<string>
     */
    private function callsIn(string $file, string $role): array
    {
        $code = (string) file_get_contents($file);
        $code = str_replace('${base(role)}', "/{$role}/notifications", $code);
        $code = strtr($code, self::SHARED_BASE[$role]);
        preg_match_all('~\b(http\.(admin|carrier_admin|carrier)|http\[role\]|c|client)\.(get|post|put|patch|delete)(?:<[^(]*?>)?\(\s*([\'`])(/[^\'`]*)\4~s', $code, $m, PREG_SET_ORDER);

        $calls = [];
        foreach ($m as [, $client, $owner, $method, , $path]) {
            if ($owner !== '' && $owner !== $role) {
                continue; // the other panel's client
            }
            $path = preg_replace(['~\$\{[^}]*\}~', '~\?.*$~'], ['{}', ''], $path);
            $calls[] = strtoupper($method).' /api'.rtrim($path, '/');
        }

        return array_values(array_diff($calls, self::NEVER_CALLED[$role] ?? []));
    }

    /** @param  array<LaravelRoute>  $routes */
    private function find(array $routes, string $method, string $path): ?LaravelRoute
    {
        $want = explode('/', trim($path, '/')); // a {} segment is any value
        foreach ($routes as $route) {
            if (! in_array($method, $route->methods(), true)) {
                continue;
            }
            $have = explode('/', $route->uri());
            if (count($have) !== count($want)) {
                continue;
            }
            foreach ($want as $i => $segment) {
                $param = str_starts_with($have[$i], '{');
                if ($segment === '{}' ? ! $param : (! $param && $segment !== $have[$i])) {
                    continue 2;
                }
            }

            return $route;
        }

        return null;
    }

    private function served(LaravelRoute $route): bool
    {
        $uses = $route->getAction('uses');
        if (! is_string($uses)) {
            return true; // a closure: answered right here
        }
        $class = explode('@', $uses)[0];
        if (class_exists($class) && $class !== ServedElsewhere::class) {
            return true;
        }

        return ! $this->isIziCarrier()
            && (DriverGatewayRoutes::covers($route) || AdminGatewayRoutes::covers($route));
    }

    /** IZI_SERVICE, or the fork's marker (a local fork may share the monolith's .env). */
    private function isIziCarrier(): bool
    {
        $marker = base_path('.split-fork.json');
        $project = is_file($marker) ? (json_decode((string) file_get_contents($marker), true)['project'] ?? null) : null;

        return ($project ?? config('internal.self')) === 'izicarrier';
    }
}
