<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->mediumIncrements('id');

            $table->string('name');
            $table->unsignedMediumInteger('state_id');
            $table->string('state_code');
            $table->unsignedMediumInteger('country_id');
            $table->char('country_code', 2);

            $table->string('type', 191)->nullable();
            $table->integer('level')->nullable();
            $table->unsignedInteger('parent_id')->nullable();

            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);

            $table->string('native')->nullable();
            $table->unsignedBigInteger('population')->nullable();

            $table->string('timezone')->nullable()
                ->comment('IANA timezone identifier (e.g., America/New_York)');

            $table->longText('translations')->nullable();

            $table->timestamp('created_at')->default('2014-01-01 12:01:01');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->boolean('flag')->default(true);

            $table->string('wikiDataId')->nullable()
                ->comment('Rapid API GeoDB Cities');

            $table->foreign('state_id')
                ->references('id')
                ->on('states')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('country_id')
                ->references('id')
                ->on('countries')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
