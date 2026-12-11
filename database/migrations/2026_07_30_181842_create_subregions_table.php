<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subregions', function (Blueprint $table) {

            $table->mediumIncrements('id');

            $table->string('name',100);

            $table->longText('translations')->nullable();

            $table->unsignedMediumInteger('region_id');

            $table->boolean('flag')->default(true);

            $table->string('wikiDataId')->nullable();

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on('regions')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subregions');
    }
};
