<?php

namespace App\Domain\Carrier\Models;

use App\Contracts\HasDisplayName;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Carrier\Access\CarrierFeature;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Employee\Models\Employee;
use App\Domain\Job\Models\Vacancy;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Carrier extends Authenticatable implements HasDisplayName
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'carrier';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'company_name',
        'tin',
        'state_incorporated',
        'website',
        'business_started_at',

        'email',
        'username',

        'password',

        'agreed_terms',
        'agreed_terms_at',
        'privacy_accepted_at',
        'privacy_policy_version',

        'status',
        'verified_at',
        'verified_by',
        'rejection_reason',

        'package_id',
        'feature_overrides',
    ];

    protected $hidden = [
        'password',
        'security_answer_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'agreed_terms' => 'boolean',
            'agreed_terms_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'verified_at' => 'datetime',
            'password' => 'hashed',
            'business_started_at' => 'date',
            'feature_overrides' => 'array',
        ];
    }

    /** @var list<string>|null */
    private ?array $resolvedFeatures = null;

    public function package(): BelongsTo
    {
        return $this->belongsTo(CarrierPackage::class, 'package_id');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(CarrierAccessLog::class);
    }

    /**
     * The package that decides the carrier's pages: its own, else the default
     * one. Null when there are no packages at all — then every page is open,
     * so a fresh install without seeded packages still works.
     */
    public function effectivePackage(): ?CarrierPackage
    {
        return $this->package_id ? $this->package : CarrierPackage::fallback();
    }

    /**
     * Pages the carrier may open: the package's, with the carrier's own
     * exceptions applied on top.
     *
     * @return list<string>
     */
    public function features(): array
    {
        if ($this->resolvedFeatures !== null) {
            return $this->resolvedFeatures;
        }

        $package = $this->effectivePackage();
        $enabled = array_fill_keys($package ? $package->featureList() : CarrierFeature::values(), true);

        foreach ($this->feature_overrides ?? [] as $feature => $on) {
            if ($on) {
                $enabled[$feature] = true;
            } else {
                unset($enabled[$feature]);
            }
        }

        // A page the installation cannot show (standalone: no driver app) stays off whatever the package says.
        return $this->resolvedFeatures = array_values(array_intersect(CarrierFeature::normalize(array_keys($enabled)), CarrierFeature::available()));
    }

    public function hasFeature(CarrierFeature|string $feature): bool
    {
        return in_array($feature instanceof CarrierFeature ? $feature->value : $feature, $this->features(), true);
    }

    /** Forget the resolved pages after the package or overrides changed. */
    public function refreshFeatures(): static
    {
        $this->resolvedFeatures = null;
        $this->unsetRelation('package');

        return $this;
    }

    // public function verifiedBy()
    // {
    //     return $this->belongsTo(User::class, 'verified_by');
    // }

    public function locations()
    {
        return $this->hasMany(CarrierLocation::class);
    }

    public function logo(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    public function avatar(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    public function tripJobs(): HasMany
    {
        return $this->hasMany(CargoTripJob::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewee');
    }

    public function truckListings(): MorphMany
    {
        return $this->morphMany(\App\Domain\TruckMarket\Models\TruckListing::class, 'seller');
    }

    public function wallet(): MorphOne
    {
        return $this->morphOne(\App\Domain\Wallet\Models\Wallet::class, 'walletable');
    }

    public function getDisplayName(): string
    {
        return $this->company_name;
    }
}
