<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();

            // Kim saqladi — driver, carrier yoki organization
            $table->morphs('postable'); // postable_id, postable_type

            // Nima qidiryapti — yuk (cargo) yoki mashina (transport_offer)
            $table->enum('search_type', ['cargo', 'transport_offer']);

            // Tezkor filtrlash uchun eng ko'p ishlatiladigan shartlar alohida (index uchun)
            $table->unsignedMediumInteger('from_city_id')->nullable();
            $table->unsignedMediumInteger('to_city_id')->nullable();

            // Qolgan barcha shartlar (narx oralig'i, transport turi, og'irlik va h.k.)
            $table->json('filters')->nullable();

            $table->string('name')->nullable(); // foydalanuvchi qidiruviga bergan nom, masalan "Toshkent-Moskva"

            $table->boolean('is_active')->default(true);
            $table->boolean('notify_push')->default(true);
            $table->boolean('notify_telegram')->default(false);

            $table->timestamp('last_notified_at')->nullable();
            $table->unsignedInteger('matches_count')->default(0);

            $table->timestamps();

            $table->index(['search_type', 'is_active']);
            $table->index(['from_city_id', 'to_city_id']);

            $table->foreign('from_city_id')->references('id')->on('cities')->nullOnDelete();
            $table->foreign('to_city_id')->references('id')->on('cities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};
