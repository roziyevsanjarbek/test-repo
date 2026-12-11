<?php

namespace App\Domain\Carrier\Admin\DataSources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One refresh of an outside data source (admin panel section 9). */
class DataSourceRun extends Model
{
    public const RUNNING = 'running';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    /** A run still "running" after this long died without saying so. */
    public const STALE_AFTER_MINUTES = 60;

    public $timestamps = false;

    protected $table = 'data_source_runs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['stats' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    /** The source's runs, newest first. */
    public static function of(DataSource $source): Builder
    {
        return self::query()->where('source', $source->value)->orderByDesc('id');
    }

    /** Whether a refresh of the source is under way (one at a time; a stale run does not count). */
    public static function isRunning(DataSource $source): bool
    {
        return self::of($source)
            ->where('status', self::RUNNING)
            ->where('started_at', '>', now()->subMinutes(self::STALE_AFTER_MINUTES))
            ->exists();
    }

    public function toPanel(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'admin' => $this->carrier_admin_id ? ['id' => $this->carrier_admin_id, 'name' => $this->admin_name] : null,
            'message' => $this->message,
            'stats' => $this->stats,
            'started_at' => $this->started_at?->format('Y-m-d H:i:s'),
            'finished_at' => $this->finished_at?->format('Y-m-d H:i:s'),
        ];
    }
}
