<?php

namespace App\Http\Resources\Job;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Job\Models\VacancyApplicationDocument
 */
class VacancyApplicationDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'comment' => $this->comment,
            'uploaded_at' => $this->uploaded_at?->format('Y-m-d H:i:s'),
            'reviewed_at' => $this->reviewed_at?->format('Y-m-d H:i:s'),
            // App\Contracts\Drivers\DriverFile, put there by ApplicationDocumentFiles::attach()
            'file' => $this->whenLoaded('file', fn () => $this->file ? [
                'id' => $this->file->id,
                'name' => $this->file->name,
                'url' => $this->file->url,
                'mime_type' => $this->file->mimeType,
                'extension' => $this->file->extension,
            ] : null),
        ];
    }
}
