<?php

namespace App\Http\Resources\Job;

use App\Contracts\HasDisplayName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One step of an application's timeline.
 *
 * @mixin \App\Domain\Job\Models\VacancyApplicationEvent
 */
class VacancyApplicationEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $actor = $this->relationLoaded('actor') ? $this->actor : null;

        return [
            'id' => $this->id,
            'from_status' => $this->from_status?->value,
            'to_status' => $this->to_status->value,
            'note' => $this->note,
            'actor' => $this->actor_type ? [
                'type' => $this->actor_type,
                'id' => $this->actor_id,
                'name' => $actor instanceof HasDisplayName ? $actor->getDisplayName() : null,
            ] : null,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
