<?php

namespace App\Domain\TruckMarket\Actions;

use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * "Tezkor e'lon" step — creates a TruckListing from the mandatory quick-form
 * fields only (docs/architecture/truck-marketplace.md §6.1). Every optional
 * technical block is added later through its own endpoint/action.
 */
class CreateDraftListingAction
{
    /**
     * NOT NULL columns with a DB default that the request accepts as
     * `nullable` — an explicit null must fall back to the default, not 500.
     */
    private const DEFAULTED = [
        'plate_hidden', 'price_type', 'barter_allowed', 'credit_allowed', 'installment_allowed',
        'mileage_status', 'service_history_exists', 'had_accident_quick',
    ];

    public function __construct(
        private readonly RecalculateCompletenessAction $recalculateCompleteness,
    ) {}

    public function execute(Model $seller, array $data): TruckListing
    {
        $data = array_filter(
            $data,
            fn ($value, string $key) => $value !== null || ! in_array($key, self::DEFAULTED, true),
            ARRAY_FILTER_USE_BOTH
        );

        return DB::transaction(function () use ($seller, $data) {
            $listing = new TruckListing($data);
            $listing->seller()->associate($seller);
            $listing->status = ListingStatus::DRAFT;
            $listing->save();
            // Pick up the DB defaults (status, mileage_status, …) for the response.
            $listing->refresh();

            return $this->recalculateCompleteness->execute($listing);
        });
    }
}
