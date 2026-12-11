<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacancy_favorites', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vacancy_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->morphs('user');

            $table->timestamps();

            $table->unique([
                'vacancy_id',
                'user_type',
                'user_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_favorites');
    }
};