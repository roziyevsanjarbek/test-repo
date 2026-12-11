<?php

use App\Models\Review;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seeds the rating cache from the reviews that already exist. Without
     * this every actor reviewed before the cache was added would read as
     * "never rated" — the columns default to 0/null and only a NEW review
     * would wake them up.
     *
     * Grouped per morph type in one statement each, rather than per actor:
     * this runs against production data.
     */
    public function up(): void
    {
        foreach (['driver' => 'drivers', 'carrier' => 'carriers'] as $morph => $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'rating_count')) {
                continue;
            }

            Review::query()
                ->visible()
                ->where('reviewee_type', $morph)
                ->groupBy('reviewee_id')
                ->selectRaw('reviewee_id, avg(rating) as average, count(*) as total')
                ->get()
                ->each(fn ($row) => DB::table($table)
                    ->where('id', $row->reviewee_id)
                    ->update([
                        'rating_avg' => round((float) $row->average, 2),
                        'rating_count' => (int) $row->total,
                    ]));
        }
    }

    public function down(): void
    {
        foreach (['drivers', 'carriers'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'rating_count')) {
                continue;
            }

            DB::table($table)->update(['rating_avg' => null, 'rating_count' => 0]);
        }
    }
};
