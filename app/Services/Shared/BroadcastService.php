<?php

namespace App\Services\Shared;

use App\Events\DriverPushNotification;
use App\Events\RecipientModelStatusUpdated;
use App\Events\RecipientPushNotification;
use App\Events\ServiceStatusUpdated;
use App\Models\Driver;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BroadcastService
{
    public function serviceStatusUpdated(
        Driver $driver,
        string $serviceType,
        int    $serviceId,
        string $status
    ): void
    {
        $notifications = Notification::query()
            ->select('type as service', DB::raw('COUNT(*) as count'))
            ->where('driver_id', $driver->id)
            ->where('is_read', false)
            ->groupBy('type')
            ->get();

        $total = $notifications->sum('count');

        broadcast(new DriverPushNotification(
            $driver->id,
            $notifications->toArray(),
            $total
        ));

        broadcast(new ServiceStatusUpdated(
            $serviceType,
            $serviceId,
            $driver->id,
            $status,
        ));
    }

    public function driverNotificationCountUpdated(Driver $driver): void
    {
        $notifications = Notification::query()
            ->select('type as service', DB::raw('COUNT(*) as count'))
            ->where('driver_id', $driver->id)
            ->where('is_read', false)
            ->groupBy('type')
            ->get();

        $total = $notifications->sum('count');

        broadcast(new DriverPushNotification(
            $driver->id,
            $notifications->toArray(),
            $total
        ));
    }

    public function recipientStatusUpdated(
        Model $recipient,
        string $modelType,
        int $modelId,
        string $status,
    ): void
    {
        $recipientType = $recipient->getMorphClass();

        $notifications = Notification::query()
            ->select('type as service', DB::raw('COUNT(*) as count'))
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipient->id)
            ->where('is_read', false)
            ->groupBy('type')
            ->get();

        $total = $notifications->sum('count');

        broadcast(new RecipientPushNotification($recipientType, $recipient->id, $notifications->toArray(), $total));
        broadcast(new RecipientModelStatusUpdated($recipientType, $recipient->id, $modelType, $modelId, $status));
    }
}
