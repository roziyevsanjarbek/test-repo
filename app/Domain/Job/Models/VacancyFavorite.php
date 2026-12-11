<?php

namespace App\Domain\Job\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class VacancyFavorite extends Model
{
    protected $fillable = [
        'vacancy_id',
        'user_id',
        'user_type',
    ];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }
}   