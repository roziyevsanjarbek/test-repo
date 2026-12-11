<?php

namespace App\Domain\Carrier\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of a carrier's package or pages. The admin is kept as id + name
 * (no relation): it may be an IziDriver admin or one of IziCarrier's own.
 * `before` and `after` hold
 * {package_id, package_name, feature_overrides, features}.
 */
class CarrierAccessLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['carrier_id', 'admin_id', 'admin_name', 'before', 'after'];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }
}
