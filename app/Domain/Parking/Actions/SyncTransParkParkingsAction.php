<?php

namespace App\Domain\Parking\Actions;

use App\Domain\Parking\Models\TruckParking;
use App\Domain\Parking\Support\TransParkClient;
use Illuminate\Support\Facades\Log;

/**
 * Brings one country's TRANSPark parkings into `truck_parkings`: map data
 * for every parking on each run, the DETAILS page only for new ones and
 * ones whose details are older than $detailsDays — never-read first, then
 * oldest, at most $detailsLimit of them (TRANSPark takes ~8 s per DETAILS
 * page). Parkings that left the map are removed.
 */
class SyncTransParkParkingsAction
{
    public function __construct(private readonly TransParkClient $client) {}

    /**
     * @param  int|null  $detailsLimit  null = no limit, 0 = map data only
     * @param  callable(int $done, int $total): void|null  $onDetails
     * @return array{found: int, created: int, updated: int, details: int, details_failed: int, removed: int}
     */
    public function __invoke(string $countryCode, ?int $detailsLimit = null, int $detailsDays = 90, ?callable $onDetails = null): array
    {
        $countryCode = strtoupper($countryCode);
        $startedAt = now()->startOfSecond();
        $stats = ['found' => 0, 'created' => 0, 'updated' => 0, 'details' => 0, 'details_failed' => 0, 'removed' => 0];

        $parkings = $this->client->parkings($countryCode);
        $stats['found'] = count($parkings);

        $existing = TruckParking::query()
            ->where('source', TruckParking::SOURCE_TRANSPARK)
            ->whereIn('source_id', array_map('strval', array_keys($parkings)))
            ->get()
            ->keyBy('source_id');

        foreach ($parkings as $sourceId => $attributes) {
            $parking = $existing->get((string) $sourceId)
                ?? new TruckParking(['source' => TruckParking::SOURCE_TRANSPARK, 'source_id' => (string) $sourceId]);

            // The map popup's name has the company glued on; once DETAILS gave the clean one, keep it.
            if ($parking->details_synced_at) {
                unset($attributes['name']);
            }

            $parking->fill([...$attributes, 'last_synced_at' => $startedAt]);
            $stats[$parking->exists ? 'updated' : 'created']++;
            $parking->save();
        }

        if ($detailsLimit !== 0) {
            $this->syncDetails($countryCode, $detailsLimit, $detailsDays, $stats, $onDetails);
        }

        // An empty map is more likely a broken request than a country that lost every parking.
        if ($parkings) {
            $stats['removed'] = TruckParking::query()
                ->where('source', TruckParking::SOURCE_TRANSPARK)
                ->where('country_code', $countryCode)
                ->where('last_synced_at', '<', $startedAt)
                ->delete();
        }

        return $stats;
    }

    private function syncDetails(string $countryCode, ?int $limit, int $detailsDays, array &$stats, ?callable $onDetails): void
    {
        $stale = TruckParking::query()
            ->where('source', TruckParking::SOURCE_TRANSPARK)
            ->where('country_code', $countryCode)
            ->where(fn ($query) => $query
                ->whereNull('details_synced_at')
                ->orWhere('details_synced_at', '<', now()->subDays($detailsDays)))
            ->orderByRaw('details_synced_at IS NOT NULL')
            ->orderBy('details_synced_at')
            ->orderBy('id')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get();

        foreach ($stale as $index => $parking) {
            try {
                $parking->fill([...$this->client->details($parking->source_id), 'details_synced_at' => now()])->save();
                $stats['details']++;
            } catch (\Throwable $e) {
                $stats['details_failed']++;
                Log::warning('TRANSPark details failed', ['source_id' => $parking->source_id, 'message' => $e->getMessage()]);
            }

            if ($onDetails) {
                $onDetails($index + 1, $stale->count());
            }
        }
    }
}
