<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TransportType extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('lookup:transport_types'));
        static::deleted(fn () => Cache::forget('lookup:transport_types'));
    }
}
