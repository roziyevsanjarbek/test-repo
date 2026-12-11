<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Operational status history is keyed by `cargo_assignment_id` — one
     * trip. Added here rather than in the create migration because
     * `cargo_assignments` is created after `cargo_status_logs`. (The file
     * name is historical: it once made the now-removed `cargo_id` optional.)
     */
    public function up(): void
    {
        Schema::table('cargo_status_logs', function (Blueprint $table) {
            $table->foreignId('cargo_assignment_id')->nullable()->after('id')
                ->constrained('cargo_assignments')->cascadeOnDelete();
            $table->index(['cargo_assignment_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::table('cargo_status_logs', function (Blueprint $table) {
            $table->dropIndex(['cargo_assignment_id', 'occurred_at']);
            $table->dropForeign(['cargo_assignment_id']);
            $table->dropColumn('cargo_assignment_id');
        });
    }
};
