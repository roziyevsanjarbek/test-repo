<?php

namespace App\Domain\Notification\Actions;

use App\Domain\Notification\Enums\NotificationCategory;
use App\Domain\Notification\Models\NotificationPreference;
use Illuminate\Database\Eloquent\Model;

/**
 * Partial update of a recipient's push settings: only what is sent changes,
 * the rest is kept. Categories keep their own state while the master switch
 * is off, so turning it back on restores them.
 */
class UpdateNotificationPreferenceAction
{
    /**
     * @param  array{push_enabled?: bool, categories?: array<string, bool>}  $data
     */
    public function execute(Model $recipient, array $data): NotificationPreference
    {
        $preference = NotificationPreference::query()->firstOrNew([
            'recipient_type' => $recipient->getMorphClass(),
            'recipient_id' => $recipient->getKey(),
        ]);

        if (array_key_exists('push_enabled', $data)) {
            $preference->push_enabled = (bool) $data['push_enabled'];
        }

        if (! empty($data['categories'])) {
            // Drop values no longer in the enum while we are at it.
            $disabled = array_values(array_intersect($preference->disabled_categories ?? [], NotificationCategory::values()));

            foreach ($data['categories'] as $key => $enabled) {
                $disabled = array_values(array_diff($disabled, [$key]));

                if (! $enabled) {
                    $disabled[] = $key;
                }
            }

            sort($disabled);
            $preference->disabled_categories = $disabled;
        }

        $preference->save();

        return $preference;
    }
}
