<?php

namespace App\Domain\Job\Models;

use App\Domain\Carrier\Models\Carrier;
use App\Models\State;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vacancy extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'carrier_id',
        'title',
        'description',
        'employment_type',
        'salary_from',
        'salary_to',
        'salary_currency',
        'requirements',
        'responsibilities',
        'license_categories',
        'min_experience_years',
        'required_documents',
        'has_trial',
        'status',
        'published_at',
        'expires_at',
    ];

    protected $casts = [
        'requirements' => 'array',
        'responsibilities' => 'array',
        'license_categories' => 'array',
        'min_experience_years' => 'integer',
        'required_documents' => 'array',
        'has_trial' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /** Provinces the vacancy hires in. */
    public function states(): BelongsToMany
    {
        return $this->belongsToMany(State::class, 'vacancy_state');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(VacancyApplication::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(VacancyView::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(VacancyFavorite::class);
    }

    public function registerView(Model $viewer): bool
    {
        $created = VacancyView::query()->insertOrIgnore([
            'vacancy_id' => $this->getKey(),
            'viewer_id' => $viewer->getKey(),
            'viewer_type' => $viewer->getMorphClass(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $created > 0;
    }
}