<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\SeverityLevel;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccidentHistory extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_accident_histories';

    protected $fillable = [
        'truck_listing_id', 'had_accident', 'part_affected', 'accident_date',
        'severity', 'frame_damaged', 'cabin_replaced', 'airbag_deployed',
    ];

    protected function casts(): array
    {
        return [
            'had_accident' => YesNoUnknown::class,
            'accident_date' => 'date',
            'severity' => SeverityLevel::class,
            'frame_damaged' => 'boolean',
            'cabin_replaced' => 'boolean',
            'airbag_deployed' => 'boolean',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
