<?php

namespace App\Domain\Job\Models;

use App\Domain\Job\Enums\VacancyApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One status change of a vacancy application, made by a Carrier or a Driver.
 */
class VacancyApplicationEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'vacancy_application_id',
        'from_status',
        'to_status',
        'actor_type',
        'actor_id',
        'note',
    ];

    protected $casts = [
        'from_status' => VacancyApplicationStatus::class,
        'to_status' => VacancyApplicationStatus::class,
    ];

    public static function record(
        VacancyApplication $application,
        ?VacancyApplicationStatus $from,
        VacancyApplicationStatus $to,
        ?Model $actor,
        ?string $note = null,
    ): self {
        return self::query()->create([
            'vacancy_application_id' => $application->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            'note' => $note,
        ]);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(VacancyApplication::class, 'vacancy_application_id');
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}
