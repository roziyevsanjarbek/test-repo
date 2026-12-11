<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Anonymous reviews always keep the real reviewer in the DB (audit/
        // security), but the public API hides their identity — only an
        // authenticated admin (IziDriver's, or IziCarrier's own moderating a
        // complaint) can still see who really left the review.
        $revealReviewer = ! $this->is_anonymous
            || $request->user('admin') !== null
            || $request->user()?->getMorphClass() === 'carrier_admin';

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            // Per-aspect scores, e.g. {"punctuality": 5, "communication": 4}.
            // Null when the reviewer only gave an overall rating.
            'categories' => $this->categories,
            'comment' => $this->comment,
            'is_anonymous' => (bool) $this->is_anonymous,

            // The reviewed party's single answer, if they wrote one.
            'reply' => $this->reply,
            'replied_at' => $this->replied_at?->format('Y-m-d H:i:s'),

            'reviewer' => $this->when(
                $this->relationLoaded('reviewer') && $revealReviewer,
                fn () => [
                    'type' => $this->reviewer_type,
                    'id' => $this->reviewer_id,
                    'name' => $this->reviewer && method_exists($this->reviewer, 'getDisplayName') ? $this->reviewer->getDisplayName() : ($this->reviewer->name ?? $this->reviewer->fio ?? null),
                ]
            ),

            'reviewee' => $this->whenLoaded('reviewee', fn () => [
                'type' => $this->reviewee_type,
                'id' => $this->reviewee_id,
                'name' => $this->reviewee && method_exists($this->reviewee, 'getDisplayName') ? $this->reviewee->getDisplayName() : ($this->reviewee->name ?? $this->reviewee->fio ?? null),
            ]),

            // What the review is about, when the query loaded it: {type, id, title}
            // where title is the trip's route for cargo / transport deals.
            'context' => $this->whenLoaded('reviewable', fn () => $this->reviewable_type ? [
                'type' => $this->reviewable_type,
                'id' => $this->reviewable_id,
                'title' => $this->contextTitle(),
            ] : null),

            // Only on the actor's own list (reviews/mine): their complaint about it.
            'my_report' => $this->when(
                array_key_exists('my_report_status', $this->resource->getAttributes()),
                fn () => $this->my_report_status ? ['status' => $this->my_report_status] : null
            ),
            'is_visible' => (bool) ($this->is_visible ?? true),

            'created_at' => $this->created_at,
        ];
    }

    private function contextTitle(): ?string
    {
        $deal = $this->reviewable;

        [$from, $to] = match ($this->reviewable_type) {
            // A trip: its one-off trip job's route.
            'cargo_assignment' => [$deal?->routeFrom()?->city?->name, $deal?->routeTo()?->city?->name],
            'transport_offer_request' => [$deal?->transportOffer?->fromCity?->name, $deal?->transportOffer?->toCity?->name],
            default => [null, null],
        };

        return $from || $to ? trim(($from ?? '—').' → '.($to ?? '—')) : null;
    }
}
