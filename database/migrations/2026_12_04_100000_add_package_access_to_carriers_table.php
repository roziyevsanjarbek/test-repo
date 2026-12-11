<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which panel pages a carrier sees: its package, plus per-carrier exceptions
 * {"chat": false, "truck_market": true} (CarrierFeature keys). No package =
 * the default package, so existing carriers keep every page they had.
 *
 * Guarded with hasColumn: a database that already got these columns by hand
 * migrates without errors.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carriers', function (Blueprint $table) {
            if (! Schema::hasColumn('carriers', 'package_id')) {
                $table->foreignId('package_id')->nullable()->after('rejection_reason')
                    ->constrained('carrier_packages')->nullOnDelete();
            }
            if (! Schema::hasColumn('carriers', 'feature_overrides')) {
                $table->json('feature_overrides')->nullable()->after('package_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('carriers', function (Blueprint $table) {
            if (Schema::hasColumn('carriers', 'package_id')) {
                $table->dropConstrainedForeignId('package_id');
            }
            if (Schema::hasColumn('carriers', 'feature_overrides')) {
                $table->dropColumn('feature_overrides');
            }
        });
    }
};
