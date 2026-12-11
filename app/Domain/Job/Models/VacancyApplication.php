<?php

namespace App\Domain\Job\Models;

use App\Domain\Job\Enums\InterviewFormat;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Carrier\Drivers\DriverProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VacancyApplication extends Model
{
    protected $fillable = [
        'vacancy_id',
        'driver_id',
        'status',
        'status_changed_at',
        'message',
        'rejection_reason',
        'applied_at',

        'interview_at',
        'interview_format',
        'interview_address',
        'interview_note',

        'offer_salary',
        'offer_currency',
        'offer_pay_period',
        'offer_start_date',
        'offer_expires_at',
        'offer_note',
        'offer_responded_at',
    ];

    protected $casts = [
        'status' => VacancyApplicationStatus::class,
        'status_changed_at' => 'datetime',
        'applied_at' => 'datetime',

        'interview_at' => 'datetime',
        'interview_format' => InterviewFormat::class,

        'offer_salary' => 'decimal:2',
        'offer_start_date' => 'date',
        'offer_expires_at' => 'datetime',
        'offer_responded_at' => 'datetime',
    ];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class, 'driver_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(VacancyApplicationEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VacancyApplicationDocument::class)->orderBy('id');
    }

    /** Applications that stayed in their stage longer than the stage allows (same rule as isLate()). */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            foreach (VacancyApplicationStatus::cases() as $status) {
                if ($hours = $status->slaHours()) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where('status', $status)
                        ->whereRaw('COALESCE(status_changed_at, applied_at, created_at) < ?', [now()->subHours($hours)]));
                }
            }
        });
    }

    /** Whether the application has stayed in its stage longer than the stage allows. */
    public function isLate(): bool
    {
        $hours = $this->status?->slaHours();
        $since = $this->status_changed_at ?? $this->applied_at ?? $this->created_at;

        return $hours !== null && $since !== null && $since->copy()->addHours($hours)->isPast();
    }
}
