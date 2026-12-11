<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'driver_id',
        'title',
        'message',
        'type',
        'is_read',
        'read_at',
        'recipient_type',
        'recipient_id',
        'notifiable_type',
        'notifiable_id',
    ];


    public function notifiable()
    {
        return $this->morphTo();
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
