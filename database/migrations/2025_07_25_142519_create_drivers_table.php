<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number')->unique();
            $table->string('fio')->nullable(); // To'liq ism
            $table->string('number')->nullable(); // passport_number yoki boshqa field
            $table->string('is_verified');
            $table->text('additional_info')->nullable(); // Qo'shimcha ma'lumotlar
            $table->timestamp('last_login_at')->nullable(); // Oxirgi login vaqti

            // PINFL (JShShIR), read off the passport by OCR and confirmed by an admin.
            $table->text('pinfl')->nullable(); // shifrlangan (encrypted cast)
            $table->char('pinfl_hash', 64)->nullable()->unique(); // HMAC: qidiruv va dublikat uchun; bitta PINFL = bitta faol akkaunt
            $table->string('pinfl_status', 20)->nullable(); // App\Domain\Driver\Enums\PinflStatus
            $table->string('pinfl_source', 10)->nullable(); // ocr | admin
            $table->string('pinfl_confidence', 10)->nullable(); // OCR: high | medium | low
            $table->unsignedBigInteger('pinfl_file_id')->nullable(); // qaysi driver_files faylidan o'qilgan
            $table->unsignedBigInteger('pinfl_duplicate_of_id')->nullable()->index(); // shu PINFL bog'langan boshqa driver
            $table->unsignedBigInteger('pinfl_confirmed_by')->nullable(); // admins.id
            $table->timestamp('pinfl_confirmed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('drivers');
    }
};
