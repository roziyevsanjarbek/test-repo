<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Disclosed defects contribute POSITIVE trust-score points (openness),
     * not negative ones — see TrustScoreLog / RecalculateTrustScoreAction.
     */
    public function up(): void
    {
        Schema::create('truck_listing_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('component', 100);
            $table->string('description', 300);
            $table->string('severity');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_listing_defects');
    }
};
