<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who changed a carrier's package or pages, when, and from what to what.
        Schema::create('carrier_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carrier_id')->constrained('carriers')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->json('before');
            $table->json('after');
            $table->timestamp('created_at')->nullable();

            $table->index(['carrier_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_access_logs');
    }
};
