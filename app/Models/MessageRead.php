<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MessageRead extends Model
{
    protected $fillable = ['message_id', 'reader_id', 'reader_type', 'read_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    // reader_id/reader_type ustunlari orqali - morphs('reader') shu nomlarni yaratadi
    public function reader(): MorphTo
    {
        return $this->morphTo();
    }
}
