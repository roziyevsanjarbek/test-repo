<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_offer_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('transport_offer_id')
                ->constrained('transport_offers')
                ->cascadeOnDelete();

            // So'rovchi — driver yoki organization (polymorphic)
            $table->morphs('requester');

            $table->decimal('cargo_weight', 8, 2)->nullable();
            $table->decimal('cargo_volume', 8, 2)->nullable();
            $table->text('message')->nullable();

            $table->string('status')->default('pending'); // pending|accepted|rejected|withdrawn|expired
            $table->timestamp('responded_at')->nullable();
            $table->string('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(['transport_offer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_offer_requests');
    }
};
