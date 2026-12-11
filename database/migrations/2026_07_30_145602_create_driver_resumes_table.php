<?php

use App\Models\Driver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_resumes', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Driver::class)
                ->unique()
                ->constrained()
                ->cascadeOnDelete();
            $table->date('birth_date')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->json('license_categories')->nullable();
            $table->decimal('desired_salary_from', 12, 2)->nullable();
            $table->string('salary_currency', 10)->default('USD');
            
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_resumes');
    }
};