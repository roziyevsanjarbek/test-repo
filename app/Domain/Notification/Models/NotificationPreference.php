<?php

namespace App\Domain\Notification\Models;

use App\Domain\Notification\Enums\NotificationCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property bool $push_enabled
 * @property list<string>|null $disabled_categories
 */
class NotificationPreference extends Model
{
    protected $fillable = [
        'recipient_type',
        'recipient_id',
        'push_enabled',
        'disabled_categories',
    ];

    protected $attributes = [
        'push_enabled' => true,
    ];

    protected function casts(): array
    {
        return [
            'push_enabled' => 'boolean',
            'disabled_categories' => 'array',
        ];
    }

    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }

    public function categoryEnabled(NotificationCategory $category): bool
    {
        return ! in_array($category->value, $this->disabled_categories ?? [], true);
    }

    /** A push of this category may go out (null category: the master switch alone decides). */
    public function allowsPush(?NotificationCategory $category): bool
    {
        return $this->push_enabled && ($category === null || $this->categoryEnabled($category));
    }
}
