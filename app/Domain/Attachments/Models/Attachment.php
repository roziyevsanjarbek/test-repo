<?php

namespace App\Domain\Attachments\Models;

use App\Domain\Carrier\Models\Carrier;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'path',
        'disk',
        'mime_type',
        'size',
    ];
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(): string
    {
        return match ($this->disk) {
            'asset' => asset($this->path),
            default => Storage::disk($this->disk)->url($this->path),
        };
    }
}