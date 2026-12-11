<?php

namespace App\Domain\TruckMarket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectronicsDiagnostics extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_electronics_diagnostics';

    protected $fillable = [
        'truck_listing_id', 'check_engine_on', 'abs_fault', 'ebs_fault', 'adblue_fault',
        'dpf_fault', 'scr_fault', 'retarder_fault', 'other_faults_note',
        'diagnostics_done', 'diagnostics_date', 'diagnostics_service_name', 'fault_codes_note',
    ];

    protected function casts(): array
    {
        return [
            'check_engine_on' => 'boolean',
            'abs_fault' => 'boolean',
            'ebs_fault' => 'boolean',
            'adblue_fault' => 'boolean',
            'dpf_fault' => 'boolean',
            'scr_fault' => 'boolean',
            'retarder_fault' => 'boolean',
            'diagnostics_done' => 'boolean',
            'diagnostics_date' => 'date',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
