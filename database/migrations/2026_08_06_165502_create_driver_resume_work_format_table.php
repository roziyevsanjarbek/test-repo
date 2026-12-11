<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('driver_resume_work_format', function (Blueprint $table) {
            $table->id();

            $table->foreignId('driver_resume_id')->constrained()->cascadeOnDelete();

            $table->foreignId('work_format_id')->constrained()->cascadeOnDelete();

            $table->unique([
                'driver_resume_id',
                'work_format_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_resume_work_format');
    }
};
