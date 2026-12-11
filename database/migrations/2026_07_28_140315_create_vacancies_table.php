<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carrier_id')
                ->constrained('carriers')
                ->cascadeOnDelete();

            $table->string('title');
            $table->text('description');

            $table->string('employment_type')->nullable();   

            $table->unsignedInteger('salary_from')->nullable();
            $table->unsignedInteger('salary_to')->nullable();
            $table->string('salary_currency', 10)->nullable();

            
            $table->json('requirements')->nullable();       
            $table->json('responsibilities')->nullable();

            // Hiring requirements: driving licence categories (LicenseCategory),
            // documents asked of an applicant at the documents stage
            // (ApplicationDocumentType), and whether a trial stage is used.
            $table->json('license_categories')->nullable();
            $table->unsignedTinyInteger('min_experience_years')->default(0);
            $table->json('required_documents')->nullable();
            $table->boolean('has_trial')->default(false);

            $table->string('status')->default('draft');      
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vacancies');
    }
};
