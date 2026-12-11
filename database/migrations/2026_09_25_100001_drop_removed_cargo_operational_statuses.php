<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * CargoOperationalStatus lost four intermediate steps; a history row
     * still holding one of them would no longer cast to the enum.
     *
     * Each removed step only ever came right after a step that stays —
     * `waiting_for_loading`/`loading` after `arrived_at_pickup`, `in_transit`
     * after `departed`, `waiting_for_unloading` after `arrived_at_destination`
     * — so deleting the rows (rather than renaming them) leaves every trip at
     * the step it would map to anyway, without doubled entries in its
     * timeline. A trip stopped at `loading` therefore resumes from
     * `arrived_at_pickup`, whose next step now asks for the documents.
     */
    public function up(): void
    {
        DB::table('cargo_status_logs')
            ->whereIn('status', ['waiting_for_loading', 'loading', 'in_transit', 'waiting_for_unloading'])
            ->delete();
    }

    public function down(): void
    {
        // Irreversible: the deleted rows carried nothing the kept steps don't.
    }
};
