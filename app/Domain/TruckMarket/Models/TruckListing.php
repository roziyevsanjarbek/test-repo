<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Enums\MileageStatus;
use App\Domain\TruckMarket\Enums\PriceType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\State;
use App\Models\TransportType;
use Database\Factories\TruckListingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TruckListing extends Model
{
    use HasFactory;

    protected static function newFactory(): TruckListingFactory
    {
        return TruckListingFactory::new();
    }

    protected $fillable = [
        'seller_id', 'seller_type',
        'transport_type_id', 'brand', 'model', 'year_manufactured', 'year_commissioned',
        'vin', 'vin_verified', 'plate_number', 'plate_hidden',
        'country_id', 'state_id', 'city_id',
        'price', 'currency_id', 'price_type', 'barter_allowed', 'credit_allowed', 'installment_allowed',
        'contact_phone',
        'mileage_km', 'mileage_status', 'mileage_at_last_service', 'service_history_exists',
        'engine_condition_quick', 'transmission_condition_quick', 'tires_condition_quick', 'had_accident_quick',
        'status', 'rejection_reason', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'vin_verified' => 'boolean',
            'plate_hidden' => 'boolean',
            'price' => 'decimal:2',
            'price_type' => PriceType::class,
            'barter_allowed' => 'boolean',
            'credit_allowed' => 'boolean',
            'installment_allowed' => 'boolean',
            'mileage_status' => MileageStatus::class,
            'service_history_exists' => YesNoUnknown::class,
            'engine_condition_quick' => ConditionRating::class,
            'transmission_condition_quick' => ConditionRating::class,
            'tires_condition_quick' => ConditionRating::class,
            'had_accident_quick' => YesNoUnknown::class,
            'status' => ListingStatus::class,
            'completeness_percent' => 'integer',
            'trust_score' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function seller(): MorphTo
    {
        return $this->morphTo();
    }

    public function transportType(): BelongsTo
    {
        return $this->belongsTo(TransportType::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function engineDetail(): HasOne
    {
        return $this->hasOne(EngineDetail::class);
    }

    public function transmissionDetail(): HasOne
    {
        return $this->hasOne(TransmissionDetail::class);
    }

    public function axleDetail(): HasOne
    {
        return $this->hasOne(AxleDetail::class);
    }

    public function brakeSystem(): HasOne
    {
        return $this->hasOne(BrakeSystem::class);
    }

    public function electronicsDiagnostics(): HasOne
    {
        return $this->hasOne(ElectronicsDiagnostics::class);
    }

    public function fuelSystem(): HasOne
    {
        return $this->hasOne(FuelSystem::class);
    }

    public function cabinFeature(): HasOne
    {
        return $this->hasOne(CabinFeature::class);
    }

    public function accidentHistory(): HasOne
    {
        return $this->hasOne(AccidentHistory::class);
    }

    public function suspensionComponents(): HasMany
    {
        return $this->hasMany(SuspensionComponent::class);
    }

    public function tires(): HasMany
    {
        return $this->hasMany(Tire::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function defects(): HasMany
    {
        return $this->hasMany(ListingDefect::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ListingMedia::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ListingDocument::class);
    }

    public function trustScoreLogs(): HasMany
    {
        return $this->hasMany(TrustScoreLog::class);
    }

    public function isOwnedBy(Model $actor): bool
    {
        return $this->seller_type === $actor->getMorphClass() && (int) $this->seller_id === (int) $actor->getKey();
    }

    /** Listings of one seller (a driver or a carrier), by morph class and id. */
    public function scopeOwnedBy($query, Model $seller)
    {
        return $query->where('seller_type', $seller->getMorphClass())->where('seller_id', $seller->getKey());
    }

    public function scopePubliclyVisible($query)
    {
        return $query->where('status', ListingStatus::ACTIVE->value);
    }
}
