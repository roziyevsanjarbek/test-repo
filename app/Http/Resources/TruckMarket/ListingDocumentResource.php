<?php

namespace App\Http\Resources\TruckMarket;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Buyer-facing (default): only the redacted derivative, never the original.
 * Owner/admin view (->asOwner()): also includes the original attachment URL.
 * See docs/architecture/truck-marketplace.md §2.4/§0.5 — this is the one
 * place in the whole domain where leaking the wrong field matters legally
 * (passport/INN/address exposure).
 */
class ListingDocumentResource extends JsonResource
{
    private bool $isOwnerView = false;

    public function asOwner(): static
    {
        $this->isOwnerView = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doc_type' => $this->doc_type?->value,
            'is_redacted' => $this->is_redacted,
            'file_url' => $this->is_redacted ? $this->file_url_redacted : null,
            'original_file_url' => $this->isOwnerView ? $this->originalFileUrl() : null,
            'created_at' => $this->created_at,
        ];
    }

    /**
     * Originals live on the private `local` disk, whose /storage route only
     * serves signed URLs — a plain url() would always answer 403.
     */
    private function originalFileUrl(): ?string
    {
        $attachment = $this->attachment;

        if (! $attachment) {
            return null;
        }

        return $attachment->disk === 'local'
            ? Storage::disk('local')->temporaryUrl($attachment->path, now()->addMinutes(30))
            : $attachment->url();
    }
}
