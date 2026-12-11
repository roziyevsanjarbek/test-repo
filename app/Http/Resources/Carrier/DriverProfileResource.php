<?php

namespace App\Http\Resources\Carrier;

use App\Http\Resources\Attachment\AttachmentResource;
use App\Http\Resources\Concerns\HasRatingSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A driver as carrier screens and the trip/vacancy endpoints show it. Same
 * keys as IziDriver's DriverResource, so the JSON the apps get is unchanged.
 *
 * @mixin \App\Domain\Carrier\Drivers\DriverProfile
 */
class DriverProfileResource extends JsonResource
{
    use HasRatingSummary;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->ratingSummary($this->resource),
            'phone_number' => $this->phone_number,
            'fio' => $this->fio,
            'number' => $this->number,
            'avatar' => $this->whenLoaded('avatar', fn () => $this->avatarFile() ? new AttachmentResource($this->avatarFile()) : null),
            'is_online' => $this->is_online,
            'last_login_at' => $this->last_login_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),

            'resume' => $this->whenLoaded('resume', fn () => $this->resume?->rendered),
        ];
    }
}
