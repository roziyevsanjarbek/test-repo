<?php

namespace App\Domain\Employee\Models;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Enums\PayPeriod;
use App\Domain\Employee\Enums\TerminationType;
use App\Domain\Job\Models\Vacancy;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Carrier\Drivers\DriverProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'carrier_id',
        'driver_id',
        'vacancy_id',
        'vacancy_application_id',
        'employee_number',
        'status',
        'source',
        'position',
        'employment_type',
        'salary',
        'salary_currency',
        'pay_period',
        'started_at',
        'ended_at',
        'termination_type',
        'termination_reason',
        'notes',
        'meta',
    ];

    protected $casts = [
        'status' => EmployeeStatus::class,
        'pay_period' => PayPeriod::class,
        'termination_type' => TerminationType::class,

        'salary' => 'decimal:2',
        'started_at' => 'date',
        'ended_at' => 'date',
        'meta' => 'array',
    ];

    /**
     * A free `EMP-000000` number; the column is unique across all carriers.
     */
    public static function generateNumber(): string
    {
        do {
            $number = 'EMP-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::withTrashed()->where('employee_number', $number)->exists());

        return $number;
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class, 'driver_id');
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(
            VacancyApplication::class,
            'vacancy_application_id'
        );
    }
}