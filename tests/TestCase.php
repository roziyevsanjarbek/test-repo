<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // TEST_CARRIER_GATEWAY=loopback php artisan test — the whole suite with
        // the app's carrier endpoints going through the driver gateway
        // (signed, /internal/v1/driver-api), as they will after the split.
        if ($mode = getenv('TEST_CARRIER_GATEWAY')) {
            config([
                'internal.carrier_gateway' => $mode,
                'internal.secrets.izidriver' => config('internal.secrets.izidriver') ?: 'test-gateway-secret',
            ]);
        }

        // TEST_DRIVER_PROFILES=snapshot — carrier code reads drivers from its
        // driver_profiles copy, filled by driver.* events (loopback, at once).
        if (getenv('TEST_DRIVER_PROFILES') === 'snapshot') {
            config([
                'internal.driver_profiles' => 'snapshot',
                'internal.event_delivery' => getenv('TEST_EVENT_DELIVERY') ?: 'loopback',
                'queue.default' => 'sync',
                'internal.secrets.izidriver' => config('internal.secrets.izidriver') ?: 'test-gateway-secret',
            ]);
        }

        // TEST_DRIVER_PROVIDER=izidriver — carrier code reaches drivers, admins
        // and reference data through IziDriver's internal API (signed as
        // izicarrier, loopback), as it will after the split.
        if ($provider = getenv('TEST_DRIVER_PROVIDER')) {
            config([
                'internal.driver_provider' => $provider,
                'internal.driver_transport' => 'loopback',
                'queue.default' => 'sync',
                'internal.secrets.izicarrier' => config('internal.secrets.izicarrier') ?: 'test-carrier-secret',
            ]);
        }

        // TEST_EVENT_DELIVERY=loopback — every driver change also goes out as a
        // signed driver.* event to /internal/v1/events, delivered right away.
        if ($delivery = getenv('TEST_EVENT_DELIVERY')) {
            config([
                'internal.event_delivery' => $delivery,
                'queue.default' => 'sync',
                'internal.secrets.izidriver' => config('internal.secrets.izidriver') ?: 'test-gateway-secret',
            ]);
        }
    }

    /**
     * For a test that needs IziDriver and IziCarrier in one codebase: skipped
     * in a fork of the split (tools/split/fork.php), which keeps one of them.
     */
    protected function needsBothProjects(string $why): void
    {
        if (is_file(base_path('.split-fork.json'))) {
            $this->markTestSkipped("Monolith only: {$why}.");
        }
    }
}
