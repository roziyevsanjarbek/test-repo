<?php

namespace App\Support\Split;

/**
 * IziCarrier without IziDriver (DRIVER_PROVIDER=none, project-split-plan.md
 * §12): its drivers are the ones carriers add by hand, kept in its own
 * driver_profiles; nothing comes from the driver app.
 */
final class Standalone
{
    public static function active(): bool
    {
        return config('internal.driver_provider') === 'none';
    }
}
