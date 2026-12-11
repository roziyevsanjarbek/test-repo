<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('queue_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkpoint_id')->constrained('checkpoints')->onDelete('cascade');
            $table->string('plate_number');
            $table->date('record_date');
            $table->time('time_slot_start');
            $table->time('time_slot_end')->nullable();
            $table->string('status');
            $table->timestamp('scraped_at');
            $table->timestamps();

            $table->unique(
                ['checkpoint_id', 'plate_number', 'record_date', 'time_slot_start'],
                'queue_records_natural_key'
            );
            $table->index(['checkpoint_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queue_records');
    }
};
