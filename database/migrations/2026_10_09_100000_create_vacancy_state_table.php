<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where a vacancy hires: one vacancy covers several provinces (`states`)
     * instead of being duplicated per province.
     */
    public function up(): void
    {
        Schema::create('vacancy_state', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();

            // states.id is a mediumIncrements column
            $table->unsignedMediumInteger('state_id');
            $table->foreign('state_id')->references('id')->on('states')->cascadeOnDelete();

            $table->unique(['vacancy_id', 'state_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_state');
    }
};
