<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\SuspensionComponentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuspensionComponent extends Model
{
    protected $table = 'truck_suspension_components';

    protected $fillable = ['truck_listing_id', 'component_type', 'condition_rating'];

    protected function casts(): array
    {
        return [
            'component_type' => SuspensionComponentType::class,
            'condition_rating' => ConditionRating::class,
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
