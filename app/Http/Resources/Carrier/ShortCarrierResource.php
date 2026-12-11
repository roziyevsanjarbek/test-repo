<?php

namespace App\Http\Resources\Carrier;

use App\Http\Resources\Carrier\CarrierLocationResource;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShortCarrierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
            $storage = app(FileStorage::class);

        return [
            'id' => $this->id,

            'company_name' => $this->company_name,
            'years_in_business' => $this->business_started_at
                ? $this->business_started_at->diffForHumans(
                    now(),
                    [
                        'parts' => 3,
                        'short' => false,
                        'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
                    ]
                )
                : null,
            'logo' => $this->whenLoaded('logo', function () use ($storage) {
                return [
                    'id' => $this->logo->id,
                    'url' => $storage->url(
                        $this->logo->path,
                        $this->logo->disk,
                    ),
                ];
            }),
            'locations' => CarrierLocationResource::collection(
                $this->whenLoaded('locations')
            ),
        ];
    }

    protected function formatDateTime($value): ?string
    {
        return $value?->format('Y-m-d H:i:s');
    }
}