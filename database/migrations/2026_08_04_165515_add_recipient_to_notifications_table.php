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
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('recipient_type')->nullable()->after('id');
            $table->unsignedBigInteger('recipient_id')->nullable()->after('recipient_type');

            $table->index(['recipient_type', 'recipient_id']);
        });

        // driver_id ni nullable qilish — raw SQL orqali, doctrine/dbal shart emas
        DB::statement('ALTER TABLE notifications MODIFY driver_id BIGINT UNSIGNED NULL');

        DB::table('notifications')->whereNotNull('driver_id')->update([
            'recipient_type' => 'driver',
        ]);
        DB::statement('UPDATE notifications SET recipient_id = driver_id WHERE driver_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['recipient_type', 'recipient_id']);
            $table->dropColumn(['recipient_type', 'recipient_id']);
        });

        DB::statement('ALTER TABLE notifications MODIFY driver_id BIGINT UNSIGNED NOT NULL');
    }
};
