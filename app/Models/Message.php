<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use softDeletes;

    protected $fillable = [
        'conversation_id', 'sender_id', 'sender_type', 'audio_path',
        'message', 'reply_to_id','type', 'file_path', 'latitude', 'longitude', 'edited_at',
    ];

    protected $casts = [
        'edited_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // app/Models/Message.php

    protected $appends = ['file_url', 'audio_url'];

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path
            ? asset('storage/' . $this->file_path)
            : null;
    }

    public function getAudioUrlAttribute(): ?string
    {
        return $this->audio_path
            ? asset('storage/' . $this->audio_path)
            : null;
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    // Xabarni kim yozgani (Driver|Admin|Carrier)
    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    // Bu xabarni kimlar o'qigani (message_reads jadvali orqali)
    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class);
    }

    public function replyTo()
    {
        return $this->belongsTo(Message::class, 'reply_to_id')->withTrashed();
    }

    public function replies(): HasMany
    {
        return $this->hasMany(MessageRead::class, 'reply_to_id');
    }


    public function getPreviewAttribute(): ?string
    {
        return match ($this->type) {
            'text'     => $this->message,
            'image'    => '📷 Rasm',
            'audio'    => '🎤 Ovozli xabar',
            'location' => '📍 Lokatsiya',
            'system'   => $this->message ?? 'Tizim xabari',
            default    => $this->message,
        };
    }
}
