<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * DriverNotificationService wrote only `driver_id`, so its rows were
 * invisible to the shared, recipient-based notification endpoints.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('notifications')
            ->whereNull('recipient_type')
            ->whereNotNull('driver_id')
            ->update([
                'recipient_type' => 'driver',
                'recipient_id' => DB::raw('driver_id'),
            ]);
    }

    public function down(): void
    {
        //
    }
};
