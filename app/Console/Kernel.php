<?php

namespace App\Console;

use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Laravel commandlarni bu yerda ro‘yxatdan o‘tkazamiz.
     */
    protected $commands = [];

    /**
     * Commandlarni avtomatik aniqlash (odatda shu qoladi)
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
