<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail explaining how truck_listings.trust_score was
     * computed (e.g. 'vin_verified' +10, 'defects_disclosed' +10) — never
     * updated in place, only inserted by RecalculateTrustScoreAction.
     */
    public function up(): void
    {
        Schema::create('truck_listing_trust_score_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('criterion', 60);
            $table->smallInteger('points');
            $table->timestamp('computed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_listing_trust_score_logs');
    }
};
