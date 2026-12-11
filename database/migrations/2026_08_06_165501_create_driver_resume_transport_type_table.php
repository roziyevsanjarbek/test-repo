<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('driver_resume_transport_type', function (Blueprint $table) {
            $table->id();

            $table->foreignId('driver_resume_id')->constrained()->cascadeOnDelete();

            $table->foreignId('transport_type_id')->constrained('transport_types')->cascadeOnDelete();

            $table->unique(
                ['driver_resume_id', 'transport_type_id'],
                'drtt_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_resume_transport_type');
    }
};
