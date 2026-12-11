<?php

namespace App\Http\Resources\Job;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Http\Resources\Carrier\ShortCarrierResource;
use App\Models\Carrier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VacancyResource extends JsonResource
{
    protected bool $hide;

    public function __construct($resource, bool $hide = false)
    {
        parent::__construct($resource);

        $this->hide = $hide;
    }
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $hide = $request->boolean('hide');
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'employment_type' => $this->employment_type,

            'salary_from' => $this->salary_from,
            'salary_to' => $this->salary_to,
            'salary_currency' => $this->salary_currency,

            'requirements' => $this->requirements,
            'responsibilities' => $this->responsibilities,

            'license_categories' => $this->license_categories ?? [],
            'min_experience_years' => (int) $this->min_experience_years,
            'required_documents' => $this->required_documents ?? [],
            'has_trial' => (bool) $this->has_trial,
            'states' => $this->whenLoaded('states', fn () => $this->states->map(fn ($state) => [
                'id' => $state->id,
                'name' => $state->name,
            ])->values()),

            'status' => $this->status,
            'published_at' => $this->formatDateTime($this->published_at),
            'expires_at' => $this->formatDateTime($this->expires_at),

            'carrier' => ShortCarrierResource::make(
                $this->whenLoaded('carrier')
            ),



            // only the calling driver's own application — never someone else's
            'my_application' => $this->when(DriverProfile::idOf($user) !== null, function () use ($user) {
                $own = $this->relationLoaded('applications')
                    ? $this->applications->firstWhere('driver_id', $user->id)
                    : $this->applications()->where('driver_id', $user->id)->first();

                return $own ? VacancyApplicationResource::make($own) : null;
            }),


            'is_favorite' => (bool) ($this->is_favorite ?? false),
            'view_count' => (int) ($this->views_count ?? 0),
            'application_count' => (int) ($this->applications_count ?? 0),

            // the carrier's own lists only (VacancyFunnel)
            'funnel' => $this->when(isset($this->resource->funnel), fn () => $this->resource->funnel),


            'created_at' => $this->formatDateTime($this->created_at),
        ];
    }

    protected function formatDateTime($value): ?string
    {
        return $value?->format('Y-m-d H:i:s');
    }
}