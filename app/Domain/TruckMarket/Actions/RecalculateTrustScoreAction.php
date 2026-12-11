<?php

namespace App\Domain\TruckMarket\Actions;

use App\Domain\TruckMarket\Enums\YesNoUnknown;
use App\Domain\TruckMarket\Models\TruckListing;

/**
 * Recomputes truck_listings.trust_score from currently-verified facts only
 * (never from "the seller simply filled a field in") and rewrites
 * truck_listing_trust_score_logs as a fresh snapshot explaining the total —
 * see docs/architecture/truck-marketplace.md §0.3 and the original schema's
 * `trust_score_log` comment. Unlike a status-history log (which must never
 * lose an intermediate state), this log describes the CURRENT breakdown, so
 * replacing it wholesale on every recalculation is correct, not a bug.
 */
class RecalculateTrustScoreAction
{
    public function execute(TruckListing $listing): TruckListing
    {
        // See RecalculateCompletenessAction — load() not loadMissing(), same reason.
        $listing->load(['electronicsDiagnostics', 'accidentHistory', 'defects', 'maintenanceRecords', 'documents', 'media']);

        $criteria = $this->evaluateCriteria($listing);

        $listing->trustScoreLogs()->delete();

        $now = now();
        $listing->trustScoreLogs()->createMany(
            collect($criteria)->map(fn (int $points, string $criterion) => [
                'criterion' => $criterion,
                'points' => $points,
                'computed_at' => $now,
            ])->values()->all()
        );

        // trust_score is deliberately NOT in TruckListing::$fillable, same
        // reasoning as completeness_percent above.
        $listing->trust_score = min(100, array_sum($criteria));
        $listing->save();

        return $listing;
    }

    /**
     * @return array<string, int> criterion => points, only for satisfied criteria
     */
    private function evaluateCriteria(TruckListing $listing): array
    {
        $criteria = [];

        if ($listing->vin_verified) {
            $criteria['vin_verified'] = 15;
        }

        if ($listing->service_history_exists === YesNoUnknown::YES) {
            $criteria['service_history_disclosed'] = 10;
        }

        if ($listing->defects->isNotEmpty()) {
            $criteria['defects_disclosed'] = 10;
        }

        if ($listing->accidentHistory !== null && $listing->accidentHistory->had_accident !== YesNoUnknown::UNKNOWN) {
            $criteria['accident_history_disclosed'] = 10;
        }

        if ($listing->electronicsDiagnostics?->diagnostics_done) {
            $criteria['diagnostics_done'] = 10;
        }

        if ($listing->maintenanceRecords->isNotEmpty()) {
            $criteria['maintenance_history_disclosed'] = 10;
        }

        if ($listing->documents->where('is_redacted', true)->isNotEmpty()) {
            $criteria['documents_verified'] = 15;
        }

        if ($listing->media->count() >= 5) {
            $criteria['media_minimum_met'] = 10;
        }

        if ((int) $listing->completeness_percent === 100) {
            $criteria['fully_complete'] = 10;
        }

        return $criteria;
    }
}
