<?php

namespace App\Domain\Job\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkFormat extends Model
{
    protected $fillable = [
        'name_key',
        'sort_order',
        'is_active',
        'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public function vacancies(): BelongsToMany
    {
        return $this->belongsToMany(
            Vacancy::class,
            'vacancy_work_format'
        );
    }

    public function resumes(): BelongsToMany
    {
        return $this->belongsToMany(
            DriverResume::class,
            'driver_resume_transport_type'
        );
    }
}