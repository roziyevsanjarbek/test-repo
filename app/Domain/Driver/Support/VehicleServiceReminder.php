<?php

namespace App\Domain\Driver\Support;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Models\VehicleServiceRecord;
use App\Models\Notification;
use App\Services\Shared\RecipientNotificationService;

/**
 * Tells a carrier when an oil change, tire change or inspection is coming
 * up (within 500 km / 14 days) and again when it is overdue. Each record is
 * announced at most once per state; editing the record (say, a new next
 * date) makes it eligible again.
 */
class VehicleServiceReminder
{
    public function __construct(
        private readonly VehicleServiceSummary $summary,
        private readonly RecipientNotificationService $notifications,
    ) {}

    /** @return int notifications sent */
    public function remind(Carrier $carrier): int
    {
        $sent = 0;
        foreach ($this->summary->attention($carrier)['due'] as $item) {
            $type = $item['due'] === 'overdue' ? 'vehicle_service_overdue' : 'vehicle_service_soon';
            $record = VehicleServiceRecord::query()->find($item['id']);
            if (! $record || $this->alreadyTold($carrier, $record, $type)) {
                continue;
            }

            $this->notifications->notifyInLocale(
                model: $record,
                recipient: $carrier,
                titleKey: "response.natification.{$type}_title",
                messageKey: "response.natification.{$type}_message",
                params: [
                    'plate' => $item['vehicle']['plate_number'],
                    'job' => fn () => __("response.natification.vehicle_service_job.{$item['type']}"),
                    'left' => fn () => $this->left($item),
                ],
                type: $type,
            );
            $sent++;
        }

        return $sent;
    }

    private function alreadyTold(Carrier $carrier, VehicleServiceRecord $record, string $type): bool
    {
        return Notification::query()
            ->where('recipient_type', $carrier->getMorphClass())
            ->where('recipient_id', $carrier->getKey())
            ->where('notifiable_type', $record->getMorphClass())
            ->where('notifiable_id', $record->getKey())
            ->where('type', $type)
            ->where('created_at', '>=', $record->updated_at)
            ->exists();
    }

    /** "380 km left", "5 days overdue" — km first, both when both are set. */
    private function left(array $item): string
    {
        $parts = [];
        if ($item['km_left'] !== null) {
            $parts[] = __($item['km_left'] > 0 ? 'response.natification.vehicle_service_km_left' : 'response.natification.vehicle_service_km_over', [
                'n' => number_format(abs($item['km_left']), 0, '.', ' '),
            ]);
        }
        if ($item['days_left'] !== null) {
            $parts[] = __($item['days_left'] >= 0 ? 'response.natification.vehicle_service_days_left' : 'response.natification.vehicle_service_days_over', [
                'n' => abs($item['days_left']),
            ]);
        }

        return implode(', ', $parts);
    }
}
