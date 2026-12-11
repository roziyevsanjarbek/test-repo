<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_electronics_diagnostics', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->boolean('check_engine_on')->default(false);
            $table->boolean('abs_fault')->default(false);
            $table->boolean('ebs_fault')->default(false);
            $table->boolean('adblue_fault')->default(false);
            $table->boolean('dpf_fault')->default(false);
            $table->boolean('scr_fault')->default(false);
            $table->boolean('retarder_fault')->default(false);
            $table->text('other_faults_note')->nullable();
            $table->boolean('diagnostics_done')->default(false);
            $table->date('diagnostics_date')->nullable();
            $table->string('diagnostics_service_name', 150)->nullable();
            $table->text('fault_codes_note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_electronics_diagnostics');
    }
};
