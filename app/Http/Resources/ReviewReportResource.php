<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'review_id' => $this->review_id,
            'reason' => $this->reason?->value,
            'reason_label' => $this->reason?->label(),
            'details' => $this->details,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'reporter' => [
                'type' => $this->reporter_type,
                'id' => $this->reporter_id,
            ],
            'resolved_at' => $this->resolved_at?->format('Y-m-d H:i:s'),
            'resolution_note' => $this->resolution_note,
            'review' => ReviewResource::make($this->whenLoaded('review')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
