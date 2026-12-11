<?php

namespace App\Console\Commands;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Models\VehicleServiceRecord;
use App\Domain\Driver\Support\VehicleServiceReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class RemindVehicleServiceCommand extends Command
{
    protected $signature = 'vehicle-service:remind';

    protected $description = 'Notify carriers about oil / tire / inspection jobs that are due soon or overdue';

    public function handle(VehicleServiceReminder $reminder): int
    {
        $carrierIds = VehicleServiceRecord::query()
            ->where(fn ($q) => $q->whereNotNull('next_due_km')->orWhereNotNull('next_due_date'))
            ->distinct()
            ->pluck('carrier_id');

        $sent = 0;
        Carrier::query()->whereIn('id', $carrierIds)->each(function (Carrier $carrier) use ($reminder, &$sent) {
            try {
                $sent += $reminder->remind($carrier);
            } catch (Throwable $e) {
                Log::error('Vehicle service reminder failed', ['carrier_id' => $carrier->id, 'message' => $e->getMessage()]);
            }
        });

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
