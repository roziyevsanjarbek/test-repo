<?php
// app/Services/Shared/RecipientNotificationService.php

namespace App\Services\Shared;

use App\Domain\Notification\Enums\NotificationCategory;
use App\Models\Admin;
use App\Models\Driver;
use App\Models\Notification;
use App\Services\ExpoPushService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecipientNotificationService
{
    public function __construct(
        private BroadcastService $broadcastService,
    ) {}

    public function notify(
        Model $model,
        Model $recipient,
        string $titleKey,
        string $messageKey,
        string $notificationMessage,
        string $type,
    ): void {
        $this->notifyAbout($model->getMorphClass(), (int) $model->getKey(), $recipient, $titleKey, $messageKey, $notificationMessage, $type);
    }

    /**
     * notify(), when only the subject's morph alias and id are known — the
     * subject may live in the other project after the split.
     */
    public function notifyAbout(
        string $notifiableType,
        int $notifiableId,
        Model $recipient,
        string $titleKey,
        string $messageKey,
        string $notificationMessage,
        string $type,
    ): void {
        if (!$recipient) {
            return;
        }

        App::setLocale($recipient->language ?? 'uz');

        Notification::query()->create([
            'recipient_type' => $recipient->getMorphClass(),
            'recipient_id' => $recipient->id,
            // The Driver notification endpoints (and the unread-count
            // broadcast) still read `driver_id` — without it a Driver's
            // notification was stored but never shown to them.
            'driver_id' => $recipient instanceof Driver ? $recipient->id : null,
            'title' => __($titleKey),
            'message' => $notificationMessage,
            'type' => $type,
            'notifiable_type' => $notifiableType,
            'notifiable_id' => $notifiableId,
            'is_read' => false,
        ]);

        // Kanal — recipient turiga qarab farqlanadi
        match (true) {
            $recipient instanceof Driver => $this->sendMobilePush($recipient, $titleKey, $notificationMessage, $notifiableType, $notifiableId, $type),
            default => $this->sendWebBroadcast($recipient, $type, $notifiableType, $notifiableId),
        };
    }

    /**
     * notify(), with the message rendered in the recipient's own language
     * and the app locale put back afterwards — so the acting user's response
     * isn't left in the recipient's language. What the recipient is told
     * about already happened: a failure is logged, never thrown.
     *
     * @param  array<string, mixed>  $params  replacements for $messageKey; a
     *                                        Closure is resolved in the recipient's locale
     */
    public function notifyInLocale(
        Model $model,
        ?Model $recipient,
        string $titleKey,
        string $messageKey,
        array $params,
        string $type,
    ): void {
        if (! $recipient) {
            return;
        }

        $locale = App::getLocale();

        try {
            App::setLocale($recipient->language ?? 'uz');

            $message = __($messageKey, array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $params));

            $this->notify($model, $recipient, $titleKey, $messageKey, $message, $type);
        } catch (Throwable $e) {
            Log::error('Failed to notify a recipient', [
                'model_type' => $model->getMorphClass(),
                'model_id' => $model->getKey(),
                'recipient_type' => $recipient->getMorphClass(),
                'recipient_id' => $recipient->getKey(),
                'type' => $type,
                'message' => $e->getMessage(),
            ]);
        } finally {
            App::setLocale($locale);
        }
    }

    /**
     * Every Admin who handles incoming work — the `admin` and `super_admin`
     * roles. Each gets their own row, so read state stays per-admin.
     *
     * Whatever the Admin is told about already happened: a failure here is
     * logged, never thrown back at the Driver whose action triggered it.
     *
     * @param  array<string, mixed>  $params  replacements for $messageKey; a
     *                                        Closure is resolved in the Admin's locale
     */
    public function notifyAdmins(
        Model $model,
        string $titleKey,
        string $messageKey,
        array $params,
        string $type,
    ): void {
        $locale = App::getLocale();

        try {
            $admins = Admin::query()->staff()->get();

            foreach ($admins as $admin) {
                App::setLocale('uz');

                $message = __($messageKey, array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $params));

                $this->notify($model, $admin, $titleKey, $messageKey, $message, $type);
            }
        } catch (Throwable $e) {
            Log::error('Failed to notify admins', [
                'model_type' => $model->getMorphClass(),
                'model_id' => $model->getKey(),
                'type' => $type,
                'message' => $e->getMessage(),
            ]);
        } finally {
            App::setLocale($locale);
        }
    }

    /**
     * The body is the already-rendered message: `__($messageKey)` alone
     * dropped its parameters and pushed raw `:cargo` placeholders.
     */
    protected function sendMobilePush(Driver $driver, string $titleKey, string $message, string $notifiableType, int $notifiableId, string $type): void
    {
        $this->broadcastService->driverNotificationCountUpdated($driver);

        if (!$driver->fcm_token) {
            return;
        }

        // Turned off in the app's notification settings: stored and counted, not pushed.
        if (! $driver->wantsPush(NotificationCategory::forNotification($notifiableType, $type))) {
            return;
        }

        app(ExpoPushService::class)->send(
            $driver->fcm_token,
            __($titleKey),
            $message,
            ['type' => $type, 'id' => $notifiableId, 'notifiable_type' => $notifiableType]
        );
    }

    protected function sendWebBroadcast(Model $recipient, string $type, string $notifiableType, int $notifiableId): void
    {
        $this->broadcastService->recipientStatusUpdated(
            recipient: $recipient,
            modelType: $notifiableType,
            modelId: $notifiableId,
            status: $type,
        );
    }
}
