<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which push notifications a recipient (for now only a Driver, in the
     * mobile app) wants. No row means everything is on. Turning a push off
     * never stops the notification from being stored.
     */
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->morphs('recipient');
            // Master switch: false = no pushes at all.
            $table->boolean('push_enabled')->default(true);
            // App\Domain\Notification\Enums\NotificationCategory values turned off.
            $table->json('disabled_categories')->nullable();
            $table->timestamps();

            $table->unique(['recipient_type', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
