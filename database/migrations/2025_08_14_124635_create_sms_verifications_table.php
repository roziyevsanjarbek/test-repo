<?php

// database/migrations/xxxx_xx_xx_create_sms_verifications_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sms_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number');
            $table->string('session_id')->unique();
            $table->string('code')->nullable(); // SMS kod (hash)
            $table->string('plain_code')->nullable(); // Development uchun (production da olib tashlang)
            $table->json('driver_data')->nullable(); // Login paytida haydovchining fio/number'i
            $table->string('telegram_chat_id')->nullable();
            $table->json('telegram_user_data')->nullable();
            $table->boolean('code_sent')->default(false);
            $table->boolean('used')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['phone_number', 'used']);
            $table->index(['session_id', 'expires_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('sms_verifications');
    }
};
