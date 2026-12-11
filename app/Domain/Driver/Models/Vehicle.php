<?php

namespace App\Domain\Driver\Models;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Job\Models\TransportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use  SoftDeletes;

    protected $table = 'vehicles';

    protected $fillable = [
        'carrier_id',
        'transport_type_id',
        'plate_number',
        'vin',
        'brand',
        'model',
        'year',
        'mileage',
        'status',
        'is_available',
        'notes',
    ];

    protected $casts = [
        'year' => 'integer',
        'mileage' => 'decimal:2',
        'is_available' => 'boolean',
        'status' => VehicleStatus::class,
    ];

    /**
     * Перевозчик-владелец машины
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /**
     * Тип транспорта
     */
    public function transportType(): BelongsTo
    {
        return $this->belongsTo(TransportType::class);
    }

    /**
     * Вся история аренд машины
     */
    public function rentals(): HasMany
    {
        return $this->hasMany(VehicleRental::class);
    }

    /**
     * Журнал обслуживания: масло, шины, ремонты, техосмотры
     */
    public function serviceRecords(): HasMany
    {
        return $this->hasMany(VehicleServiceRecord::class);
    }

    /**
     * Текущая активная аренда
     */
    public function activeRental(): HasOne
    {
        return $this->hasOne(VehicleRental::class)
            ->where('status', 'active');
    }
}