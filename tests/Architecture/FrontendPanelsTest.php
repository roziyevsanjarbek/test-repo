<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Support\Architecture\FrontendGraph;

/**
 * The panels app is split like the backend (project-split-plan.md, phase 6):
 * the admin panel goes with IziDriver, the carrier panel and the landing with
 * IziCarrier. Files used by both are copied into both; a file of one panel
 * must never be needed by the other, or that project's build would break.
 */
class FrontendPanelsTest extends TestCase
{
    /** Files only one side may need, by the panel(s) of that side. */
    private const OWNED = [
        'admin' => [
            'views/admin/*',
            'layouts/AdminLayout.vue',
            'components/access/*',
            'components/services/*',
            // CarrierDrawer, CarrierAccessSection, CarrierPackagesBoard and the
            // drawer pieces are shared: both admin panels pass their own API.
            'components/users/DriverDrawer.vue',
            'api/access.ts',
            'api/adminDashboard.ts',
            'api/carrierAccess.ts',
            'api/servicePrices.ts',
            'api/services.ts',
            'api/users.ts',
            'composables/useNotificationTarget.ts',
            'composables/usePermissions.ts',
        ],
        'carrier,landing,carrier-admin' => [
            'views/carrier/*',
            'views/carrier-admin/*',
            'layouts/CarrierAdminLayout.vue',
            'config/carrierAdminMenu.ts',
            'api/carrierAdmin.ts',
            'composables/useCarrierAdminPermissions.ts',
            'views/LandingView.vue',
            'views/auth/CarrierRegisterView.vue',
            'layouts/CarrierLayout.vue',
            'components/carrier/*',
            'components/landing/*',
            'api/carrier.ts',
            'api/landing.ts',
            'composables/useCarrierNotificationTarget.ts',
        ],
    ];

    private FrontendGraph $graph;

    protected function setUp(): void
    {
        $this->graph = FrontendGraph::load();
        if (! is_dir(dirname(__DIR__, 2).'/frontend/src')) {
            $this->markTestSkipped('No frontend in this copy.');
        }
    }

    public function test_each_side_builds_without_the_other_sides_files(): void
    {
        $present = $this->graph->panels();

        foreach (self::OWNED as $owners => $patterns) {
            $owners = explode(',', $owners);
            $others = array_values(array_diff($present, $owners));
            if ($others === []) {
                continue; // a fork with only this side
            }

            $leaks = [];
            foreach (array_keys($this->graph->reach($others)) as $file) {
                foreach ($patterns as $pattern) {
                    if (fnmatch($pattern, $file)) {
                        $leaks[] = $file;
                    }
                }
            }

            $this->assertSame([], $leaks, implode(', ', $others).' must not need files of '.implode(', ', $owners));
        }
    }

    public function test_every_frontend_file_is_used_by_some_panel(): void
    {
        $reached = $this->graph->reach($this->graph->panels());
        $unused = array_values(array_filter($this->graph->files(), fn ($file) => ! isset($reached[$file])));

        $this->assertSame([], $unused, 'not imported by any panel (dead code, or an import the split tool cannot see)');
    }

    public function test_the_monolith_has_every_panel(): void
    {
        if (is_file(dirname(__DIR__, 2).'/.split-fork.json')) {
            $this->markTestSkipped('A fork keeps only its own panels.');
        }

        $this->assertEqualsCanonicalizing(['admin', 'carrier', 'carrier-admin', 'landing'], $this->graph->panels());
    }
}
