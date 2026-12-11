<?php

use App\Domain\Carrier\Models\Carrier;
use App\Infrastructure\Carrier\CarrierChatAccess;
use App\Models\Admin;
use App\Models\Conversation;
use App\Models\Driver;
use App\Support\Split\Standalone;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('support.{conversationId}', function ($user, $conversationId) {

    if (auth('driver')->check()) {
        $user = auth('driver')->user();
    } elseif (auth('admin')->check()) {
        $user = auth('admin')->user();
    } elseif (auth('carrier')->check()) {
        $user = auth('carrier')->user();
    } elseif (Standalone::active() && auth('carrier_admin')->check()) {
        $user = auth('carrier_admin')->user();
    } else {
        return false;
    }

    $conversation = Conversation::find($conversationId);

    // A chat with a carrier lives in IziCarrier once the projects are apart:
    // it says whether the driver or admin may listen.
    $carrierAccess = app(CarrierChatAccess::class);
    if (($user instanceof Driver || $user instanceof Admin) && $carrierAccess->decides($conversation)) {
        return ctype_digit((string) $conversationId) && ($user instanceof Driver
            ? $carrierAccess->driverMayListen($user->id, (int) $conversationId)
            : $carrierAccess->adminMayListen($user->id, (int) $conversationId));
    }

    if (! $conversation) {
        return false;
    }

    // Driver - faqat o'zi ishtirokchi bo'lgan suhbatga kira oladi
    if ($user instanceof Driver) {
        return $conversation->participants()
            ->where('participant_id', $user->id)
            ->where('participant_type', 'driver')
            ->exists();
    }

    // Carrier - faqat o'zi ishtirokchi bo'lgan suhbatga kira oladi
    if ($user instanceof Carrier) {
        return $conversation->participants()
            ->where('participant_id', $user->id)
            ->where('participant_type', 'carrier')
            ->exists();
    }

    // Admin:
    // - hali hech bir admin javob bermagan support suhbati - istalgan admin kira oladi
    // - qolgan hamma suhbatda (jumladan driver↔carrier shaxsiy suhbatlari) -
    //   faqat haqiqiy ishtirokchi bo'lgan admin
    // Standalone IziCarrier's own admins (carrier_admin) answer support the same way.
    if ($user instanceof Admin || $user->getMorphClass() === 'carrier_admin') {
        if ($conversation->isSupport() && ! $conversation->participants()->whereIn('participant_type', Conversation::ADMIN_TYPES)->exists()) {
            return true;
        }

        return $conversation->participants()
            ->where('participant_id', $user->id)
            ->where('participant_type', $user->getMorphClass())
            ->exists();
    }

    return false;
});

// Personal channels (chat.unread.updated etc.): the id alone is not enough —
// driver #43 and carrier #43 are different people, so check the guard too.
foreach (['admin', 'driver', 'carrier', 'carrier_admin'] as $personalGuard) {
    Broadcast::channel($personalGuard.'.{id}', function ($user, $id) use ($personalGuard) {
        $model = auth($personalGuard)->user();

        return $model !== null && (int) $model->id === (int) $id;
    });
}

Broadcast::channel('queue.driver.{id}', function ($user, $id) {
    $driver = auth('driver')->user();

    if (! $driver) {
        return false;
    }

    return (int) $driver->id === (int) $id;
});

Broadcast::channel('recipient.{type}.{id}', function ($user, $type, $id) {
    if (! in_array($type, ['carrier', 'admin', 'carrier_admin'], true)) {
        return false;
    }

    $model = auth($type)->user();

    if (! $model) {
        return false;
    }

    return (int) $model->id === (int) $id;
});
