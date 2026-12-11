<?php

namespace App\Http\Resources\Job;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Support\ApplicationMatchScore;
use App\Http\Resources\Attachment\AttachmentResource;
use App\Http\Resources\Carrier\DriverProfileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Job\Models\VacancyApplication
 */
class VacancyApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $forCarrier = $request->user() instanceof Carrier;
        $slaHours = $this->status?->slaHours();
        $stageSince = $this->status_changed_at ?? $this->applied_at ?? $this->created_at;

        return [
            'id' => $this->id,

            'vacancy_id' => $this->vacancy_id,
            'driver_id' => $this->driver_id,
            'avatar' => $this->whenLoaded('driver', fn () => $this->driver->avatarFile() ? new AttachmentResource($this->driver->avatarFile()) : null),
            'status' => $this->status?->value,
            'status_changed_at' => $this->status_changed_at?->format('Y-m-d H:i:s'),
            // when the application counts as late in its stage; null when no one has to act
            'stage_deadline_at' => $slaHours && $stageSince ? $stageSince->copy()->addHours($slaHours)->format('Y-m-d H:i:s') : null,
            'is_late' => $this->isLate(),
            'message' => $this->message,
            'rejection_reason' => $this->rejection_reason,

            'interview' => $this->interview_at ? [
                'at' => $this->interview_at->format('Y-m-d H:i:s'),
                'format' => $this->interview_format?->value,
                'address' => $this->interview_address,
                'note' => $this->interview_note,
            ] : null,

            'offer' => $this->offer_salary !== null || $this->offer_start_date || $this->offer_note ? [
                'salary' => $this->offer_salary !== null ? (float) $this->offer_salary : null,
                'currency' => $this->offer_currency,
                'pay_period' => $this->offer_pay_period,
                'start_date' => $this->offer_start_date?->format('Y-m-d'),
                'expires_at' => $this->offer_expires_at?->format('Y-m-d H:i:s'),
                'is_expired' => (bool) $this->offer_expires_at?->isPast(),
                'note' => $this->offer_note,
                'responded_at' => $this->offer_responded_at?->format('Y-m-d H:i:s'),
            ] : null,

            'applied_at' => $this->applied_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),

            'match' => $this->when(
                $forCarrier && $this->relationLoaded('vacancy') && $this->relationLoaded('driver') && $this->driver?->relationLoaded('resume'),
                fn () => ApplicationMatchScore::for($this->resource),
            ),

            // documents_count / documents_approved_count / documents_uploaded_count from withCount
            'documents_summary' => $this->when(isset($this->documents_count), fn () => [
                'total' => (int) $this->documents_count,
                'approved' => (int) ($this->documents_approved_count ?? 0),
                'to_review' => (int) ($this->documents_uploaded_count ?? 0),
                // the driver's list: requested or returned, still to be sent
                'to_send' => $this->when(isset($this->documents_pending_count), fn () => (int) $this->documents_pending_count),
            ]),
            'documents' => VacancyApplicationDocumentResource::collection($this->whenLoaded('documents')),
            'events' => VacancyApplicationEventResource::collection($this->whenLoaded('events')),

            // set by the controller: things the carrier should know before acting
            'warnings' => $this->when($forCarrier && isset($this->resource->warnings), fn () => $this->resource->warnings),

            'vacancy' => ShortVacancyResource::make($this->whenLoaded('vacancy')),
            'driver' => DriverProfileResource::make($this->whenLoaded('driver')),
        ];
    }
}
