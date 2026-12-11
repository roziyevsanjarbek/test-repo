<?php

namespace App\Domain\Job\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class VacancyView extends Model
{
    protected $fillable = [
        'vacancy_id',
        'viewer_id',
        'viewer_type',
    ];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function viewer(): MorphTo
    {
        return $this->morphTo();
    }
}