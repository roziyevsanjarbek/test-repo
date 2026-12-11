<?php

namespace App\Infrastructure\Standalone;

use App\Contracts\Admins\AdminDesk;

/**
 * AdminDesk of a standalone IziCarrier. Its own admins (phase 7a, step 2)
 * will answer carrier support; until then nobody is on the desk.
 */
class StandaloneAdminDesk implements AdminDesk
{
    public function staffIds(): array
    {
        return [];
    }

    public function chatMessage(int $adminId, string $text): void {}
}
