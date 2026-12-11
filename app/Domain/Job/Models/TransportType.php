<?php

namespace App\Domain\Job\Models;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\Driver\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Cache;

class TransportType extends Model
{

    protected $table = 'transport_types';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'name_ru',
        'slug',
        'is_active',
        'sort_order',
        'tonnage',
        'volume',
        'length',
        'width',
        'height',
        'image_url',
        'translations',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'sort_order'  => 'integer',
        'tonnage'     => 'decimal:2',
        'volume'      => 'decimal:2',
        'length'      => 'decimal:2',
        'width'       => 'decimal:2',
        'height'      => 'decimal:2',
        'translations'=> 'array',
    ];

    /**
     * Shares the `transport_types` table with App\Models\TransportType,
     * which caches the lookup list under `lookup:transport_types` — that
     * cache must be busted from here too, since this model is a separate
     * write path against the same rows.
     */
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('lookup:transport_types'));
        static::deleted(fn () => Cache::forget('lookup:transport_types'));
    }

    public function photo(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }


    public function vacancies(): BelongsToMany
    {
        return $this->belongsToMany(
            Vacancy::class,
            'vacancy_transport_type'
        );
    }

    public function resumes(): BelongsToMany
    {
        return $this->belongsToMany(
            DriverResume::class,
            'driver_resume_transport_type'
        );
    }
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}