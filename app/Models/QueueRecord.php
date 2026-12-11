<?php

namespace App\Models;

use App\Enums\QueueRecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueRecord extends Model
{
    protected $fillable = [
        'checkpoint_id',
        'plate_number',
        'record_date',
        'time_slot_start',
        'time_slot_end',
        'status',
        'scraped_at',
    ];

    protected $casts = [
        'record_date' => 'date',
        'scraped_at'  => 'datetime',
        'status'      => QueueRecordStatus::class,
    ];

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class);
    }
}
