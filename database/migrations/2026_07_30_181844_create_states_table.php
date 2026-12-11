<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table) {

            $table->mediumIncrements('id');

            $table->string('name');
            $table->unsignedMediumInteger('country_id');
            $table->char('country_code', 2);

            $table->string('fips_code')->nullable();
            $table->string('iso2')->nullable();
            $table->string('iso3166_2', 10)->nullable();

            $table->string('type')->nullable();
            $table->integer('level')->nullable();
            $table->unsignedInteger('parent_id')->nullable();

            $table->string('native')->nullable();

            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            $table->string('timezone')->nullable();

            $table->longText('translations')->nullable();

            $table->unsignedBigInteger('population')->nullable();

            $table->boolean('flag')->default(true);

            $table->string('wikiDataId')->nullable();

            $table->timestamps();

            $table->foreign('country_id')
                ->references('id')
                ->on('countries')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('states');
    }
};
