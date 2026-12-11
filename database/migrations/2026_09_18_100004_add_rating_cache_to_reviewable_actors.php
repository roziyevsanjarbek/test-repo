<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Denormalised rating: the `reviews`
     * table stays the single source of truth and these columns are a cache
     * that nothing hand-writes — App\Observers\ReviewObserver recomputes them
     * whenever a review is created, edited, hidden or deleted.
     *
     * The reason is listings: a driver list previously paid one AVG()
     * subquery per row through HasRatingSummary, so 20 drivers meant 20 extra
     * round trips. Sorting "best rated first" was not expressible at all.
     */
    private const TABLES = ['drivers', 'carriers'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->decimal('rating_avg', 3, 2)->nullable();
                $t->unsignedInteger('rating_count')->default(0);

                $t->index(['rating_avg', 'rating_count']);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropIndex($table.'_rating_avg_rating_count_index');
                $t->dropColumn(['rating_avg', 'rating_count']);
            });
        }
    }
};
