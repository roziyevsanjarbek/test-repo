<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacancy_views', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vacancy_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->morphs('viewer');

            $table->timestamps();

            $table->unique([
                'vacancy_id',
                'viewer_type',
                'viewer_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_views');
    }
};