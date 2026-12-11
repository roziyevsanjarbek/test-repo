<?php

namespace App\Http\Resources\Carrier;

use App\Http\Resources\Carrier\CarrierLocationResource;
use App\Http\Resources\Concerns\HasRatingSummary;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarrierResource extends JsonResource
{
    use HasRatingSummary;

    public function toArray(Request $request): array
    {
        $storage = app(FileStorage::class);

        return [
            'id' => $this->id,
            ...$this->ratingSummary($this->resource),
            'company_name' => $this->company_name,
            'logo' => $this->when(
                $this->relationLoaded('logo'),
                fn() => $this->logo
                ? [
                    'id' => $this->logo->id,
                    'url' => $storage->url(
                        $this->logo->path,
                        $this->logo->disk,
                    ),
                ]
                : null
            ),

            'vehicles_count' => (int) ($this->vehicles_count ?? 0),
            'employees_count' => (int) ($this->employees_count ?? 0),

            'state_incorporated' => $this->state_incorporated,
            'website' => $this->website,
            'business_started_at' => $this->business_started_at?->format('Y-m-d'),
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
            'tin' => $this->tin,


            'email' => $this->email,
            'username' => $this->username,


            'agreed_terms' => (bool) $this->agreed_terms,
            'agreed_terms_at' => $this->formatDateTime($this->agreed_terms_at),

            'status' => $this->status,
            'verified_at' => $this->formatDateTime($this->verified_at),
            'verified_by' => $this->verified_by,
            'rejection_reason' => $this->rejection_reason,


            // Panel pages: present when the `package` relation is loaded (me, admin card).
            $this->mergeWhen($this->relationLoaded('package'), fn () => [
                'package' => $this->package
                    ? ['id' => $this->package->id, 'name' => $this->package->name]
                    : null,
                'feature_overrides' => (object) ($this->feature_overrides ?? []),
                'features' => $this->features(),
            ]),

            'locations' => CarrierLocationResource::collection(
                $this->whenLoaded('locations')
            ),

            'created_at' => $this->formatDateTime($this->created_at),
            'updated_at' => $this->formatDateTime($this->updated_at),
        ];
    }

    protected function formatDateTime($value): ?string
    {
        return $value?->format('Y-m-d H:i:s');
    }
}