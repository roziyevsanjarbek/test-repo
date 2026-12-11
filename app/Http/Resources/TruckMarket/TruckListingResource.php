<?php

namespace App\Http\Resources\TruckMarket;

use App\Domain\TruckMarket\Enums\MediaType;
use App\Http\Resources\Concerns\HasRatingSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Call ->asOwner() before ->toArray() is invoked (i.e. right after `make()`,
 * on the resource returned to the listing's own seller) to reveal a hidden
 * plate number and the contact phone. Everyone else — including any other
 * guard's controller, and the public no-auth browse — gets the masked view
 * by default (contact_phone null; only city/state/country name+coordinates,
 * never a street address, since a truck listing has none — same "no
 * contact, no exact address" rule as the Cargo dashboard).
 *
 * ->withContact() reveals contact_phone to a buyer — used only by the public
 * single-listing detail, never by a list, so phones can't be scraped in bulk.
 *
 * Relations are emitted only when the caller eager-loaded them: `media`
 * (gallery + cover_url), `documents` (redacted-only unless owner), and the
 * technical blocks (`details`).
 */
class TruckListingResource extends JsonResource
{
    use HasRatingSummary;

    private bool $isOwnerView = false;

    private bool $revealContact = false;

    private const DETAIL_RELATIONS = [
        'engineDetail' => 'engine',
        'transmissionDetail' => 'transmission',
        'axleDetail' => 'axle',
        'brakeSystem' => 'brakes',
        'electronicsDiagnostics' => 'electronics',
        'fuelSystem' => 'fuel_system',
        'cabinFeature' => 'cabin',
        'accidentHistory' => 'accident_history',
        'suspensionComponents' => 'suspension_components',
        'tires' => 'tires',
        'maintenanceRecords' => 'maintenance_records',
        'defects' => 'defects',
    ];

    /** Relations the full detail view (owner show / public show) loads. */
    public static function detailRelations(): array
    {
        return [
            'country', 'state', 'city', 'seller', 'transportType', 'currency',
            'media.attachment', 'documents.attachment',
            ...array_keys(self::DETAIL_RELATIONS),
        ];
    }

    /** Relations a list card needs. */
    public static function listRelations(): array
    {
        return ['country', 'state', 'city', 'seller', 'transportType', 'currency', 'media.attachment'];
    }

    public function asOwner(): static
    {
        $this->isOwnerView = true;

        return $this;
    }

    public function withContact(): static
    {
        $this->revealContact = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seller' => array_merge(
                ['type' => $this->seller_type, 'id' => $this->seller_id],
                ($this->relationLoaded('seller') && $this->seller) ? [
                    'name' => $this->seller->getDisplayName(),
                    ...$this->ratingSummary($this->seller),
                ] : []
            ),
            'transport_type_id' => $this->transport_type_id,
            'transport_type' => $this->whenLoaded('transportType', fn () => $this->transportType ? [
                'id' => $this->transportType->id,
                'name' => $this->transportType->name,
                'image_url' => $this->transportType->image_url,
            ] : null),
            'brand' => $this->brand,
            'model' => $this->model,
            'year_manufactured' => $this->year_manufactured,
            'year_commissioned' => $this->year_commissioned,
            'vin' => $this->vin,
            'vin_verified' => $this->vin_verified,
            'plate_number' => ($this->isOwnerView || ! $this->plate_hidden) ? $this->plate_number : null,
            'plate_hidden' => $this->plate_hidden,
            'country_id' => $this->country_id,
            'state_id' => $this->state_id,
            'city_id' => $this->city_id,
            'country' => $this->whenLoaded('country', fn () => $this->country ? ['id' => $this->country->id, 'name' => $this->country->name] : null),
            'state' => $this->whenLoaded('state', fn () => $this->state ? ['id' => $this->state->id, 'name' => $this->state->name] : null),
            'city' => $this->whenLoaded('city', fn () => $this->city ? [
                'id' => $this->city->id,
                'name' => $this->city->name,
                'latitude' => (float) $this->city->latitude,
                'longitude' => (float) $this->city->longitude,
            ] : null),
            'price' => $this->price,
            'currency_id' => $this->currency_id,
            'currency' => $this->whenLoaded('currency', fn () => $this->currency ? [
                'id' => $this->currency->id,
                'code' => $this->currency->code,
                'symbol' => $this->currency->symbol,
            ] : null),
            'price_type' => $this->price_type?->value,
            'barter_allowed' => $this->barter_allowed,
            'credit_allowed' => $this->credit_allowed,
            'installment_allowed' => $this->installment_allowed,
            'contact_phone' => ($this->isOwnerView || $this->revealContact) ? $this->contact_phone : null,
            'mileage_km' => $this->mileage_km,
            'mileage_status' => $this->mileage_status?->value,
            'mileage_at_last_service' => $this->mileage_at_last_service,
            'service_history_exists' => $this->service_history_exists?->value,
            'engine_condition_quick' => $this->engine_condition_quick?->value,
            'transmission_condition_quick' => $this->transmission_condition_quick?->value,
            'tires_condition_quick' => $this->tires_condition_quick?->value,
            'had_accident_quick' => $this->had_accident_quick?->value,
            'status' => $this->status?->value,
            'rejection_reason' => $this->isOwnerView ? $this->rejection_reason : null,
            'completeness_percent' => $this->completeness_percent,
            'trust_score' => $this->trust_score,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'cover_url' => $this->whenLoaded('media', fn () => $this->media
                ->first(fn ($media) => $media->media_type === MediaType::PHOTO)?->attachment?->url()),
            'media_count' => $this->whenLoaded('media', fn () => $this->media->count()),
            'media' => $this->whenLoaded('media', fn () => ListingMediaResource::collection($this->media)),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents
                // Buyers only ever see documents an admin has redacted.
                ->filter(fn ($document) => $this->isOwnerView || $document->is_redacted)
                ->map(fn ($document) => $this->isOwnerView
                    ? ListingDocumentResource::make($document)->asOwner()
                    : ListingDocumentResource::make($document))
                ->values()),
            'details' => $this->when(
                $this->relationLoaded('engineDetail'),
                fn () => collect(self::DETAIL_RELATIONS)
                    ->mapWithKeys(fn (string $key, string $relation) => [
                        $key => $this->{$relation}?->makeHidden(['truck_listing_id', 'created_at', 'updated_at']),
                    ])
            ),
        ];
    }
}
