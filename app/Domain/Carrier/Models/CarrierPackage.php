<?php

namespace App\Domain\Carrier\Models;

use App\Domain\Carrier\Access\CarrierFeature;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property list<string> $features
 * @property bool $is_default
 */
class CarrierPackage extends Model
{
    protected $fillable = ['name', 'description', 'features', 'is_default'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function carriers(): HasMany
    {
        return $this->hasMany(Carrier::class, 'package_id');
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    /** The package given on approval and used for carriers without one. */
    public static function fallback(): ?self
    {
        return static::query()->default()->orderBy('id')->first();
    }

    /** @return list<string> */
    public function featureList(): array
    {
        return CarrierFeature::normalize($this->features ?? []);
    }
}
