<?php

namespace App\Http\Controllers\Api\Driver;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Drivers\DriverResumes;
use App\Domain\Carrier\Support\CarrierDriverAccess;
use App\Http\Controllers\Controller;
use App\Http\Resources\Carrier\DriverProfileResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Served at carrier/drivers/{id}: IziCarrier's code, despite the folder. */
class DriverController extends Controller
{
    /** A carrier's view of a driver — only for its applicants and (former) employees. */
    public function show(int $driverId)
    {
        $carrier = auth('carrier')->user();
        abort_if(! app(CarrierDriverAccess::class)->allows($carrier->id, $driverId), 404, 'Driver not found');

        $driver = (DriverProfile::findOrFetch((int) $driverId) ?? throw (new ModelNotFoundException)->setModel(DriverProfile::class, [$driverId]))->load('avatar');
        DriverResumes::on($driver);

        return $this->success(DriverProfileResource::make($driver));
    }
}
