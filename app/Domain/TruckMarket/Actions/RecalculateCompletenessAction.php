<?php

namespace App\Domain\TruckMarket\Actions;

use App\Domain\TruckMarket\Models\TruckListing;

/**
 * Drives the "78% to'liq" indicator. The mandatory quick-listing fields are
 * always present once a TruckListing row exists, so they count as a fixed
 * 40-point baseline; the remaining 60 points are split evenly across the 12
 * optional detail sections (5 points each) — matching the mobile "tezkor
 * e'lon vs batafsil e'lon" flow described in docs/architecture/
 * truck-marketplace.md §6.
 */
class RecalculateCompletenessAction
{
    private const POINTS_PER_SECTION = 5;

    public function execute(TruckListing $listing): TruckListing
    {
        // Force a fresh reload (not loadMissing) — a caller that just created
        // a child row (e.g. ListingMediaController::store()) on this same
        // in-memory $listing instance would otherwise see a stale, already-
        // cached empty relation.
        $listing->load([
            'engineDetail', 'transmissionDetail', 'axleDetail', 'brakeSystem',
            'electronicsDiagnostics', 'fuelSystem', 'cabinFeature', 'accidentHistory',
            'suspensionComponents', 'tires', 'media', 'documents',
        ]);

        $sectionsPresent = collect([
            $listing->engineDetail !== null,
            $listing->transmissionDetail !== null,
            $listing->axleDetail !== null,
            $listing->brakeSystem !== null,
            $listing->electronicsDiagnostics !== null,
            $listing->fuelSystem !== null,
            $listing->cabinFeature !== null,
            $listing->accidentHistory !== null,
            $listing->suspensionComponents->isNotEmpty(),
            $listing->tires->isNotEmpty(),
            $listing->media->isNotEmpty(),
            $listing->documents->isNotEmpty(),
        ])->filter()->count();

        $completeness = 40 + ($sectionsPresent * self::POINTS_PER_SECTION);

        // completeness_percent is deliberately NOT in TruckListing::$fillable
        // (it must only ever be system-computed, never settable via a plain
        // update([...]) mass-assignment call), so it is set directly here.
        $listing->completeness_percent = min(100, $completeness);
        $listing->save();

        return $listing;
    }
}
