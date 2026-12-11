<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();

            // Kim baho qo'ydi — driver|carrier|admin
            $table->morphs('reviewer');
            // Kimga baho qo'yildi — driver|carrier|admin
            $table->morphs('reviewee');
            // Nima yuzasidan baho qo'yildi — masalan TransportOfferRequest,
            // kelajakda CargoAssignment, TripDeclaration va h.k.
            $table->nullableMorphs('reviewable');

            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();

            $table->timestamps();

            $table->unique(
                ['reviewable_type', 'reviewable_id', 'reviewer_type', 'reviewer_id'],
                'review_unique_per_reviewer'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
