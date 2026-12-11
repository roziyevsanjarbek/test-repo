<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Contracts\Drivers\DriverDirectory;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Drivers\DriverResumes;
use App\Domain\Driver\Enums\VehicleRentalStatus;
use App\Domain\Driver\Models\VehicleRental;
use App\Domain\Employee\Actions\CreateEmployeeReviewAction;
use App\Domain\Employee\Actions\IndexEmployeesAction;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Job\Actions\Application\HireFromApplicationAction;
use App\Domain\Job\Models\VacancyApplication;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\IndexEmployeeRequest;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\StoreEmployeeWithDriverRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\ReviewResource;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\JsonResponse;

class EmployeeController extends Controller
{
    public function index(
        IndexEmployeeRequest $request,
        IndexEmployeesAction $action
    )
    {
        $carrier = auth()->user();

        $employees = $action->execute(
            carrierId: $carrier->id,
            filters: $request->validated(),
        );


        return $this->responsePagination(
            $employees,
            EmployeeResource::collection(
                $employees->items()
            )
        );
    }

    public function activeEmployees(): JsonResponse
    {
        $carrier = auth()->user();

        $employees = Employee::query()
            ->where('carrier_id', $carrier->id)
            ->where('status', EmployeeStatus::ACTIVE)
            ->with([
                'driver:id,fio',
                'driver.avatar',
            ])
            ->select([
                'id',
                'driver_id',
            ])
            ->get();

        return $this->success(
            data: $employees->map(fn(Employee $employee) => [
                'employee_id' => $employee->id,
                'driver_id' => $employee->driver_id,
                'name' => $employee->driver?->fio,
                'avatar' => $employee->driver?->avatarFile()
                    ? [
                        'url' => $employee->driver->avatarFile()->url(),
                    ]
                    : null,
            ]),
        );
    }

    public function show(Employee $employee)
    {
        $carrier = auth()->user();

        if ($employee->carrier_id !== $carrier->id) {
            return $this->error(
                'Employee not found.',
                404
            );
        }

        $employee->load(['driver.avatar']);
        DriverResumes::on($employee);

        return $this->success(
            new EmployeeResource($employee)
        );
    }

    /**
     * Hire an existing driver.
     */
    public function store(StoreEmployeeRequest $request, HireFromApplicationAction $hire)
    {
        $carrier = auth('carrier')->user();

        $application = VacancyApplication::query()
            ->findOrFail($request->integer('vacancy_application_id'));

        $employee = $hire->execute($application, $carrier, $request->only([
            'position',
            'employment_type',
            'salary',
            'salary_currency',
            'pay_period',
            'started_at',
            'notes',
            'meta',
        ]));

        $employee->load([
            'driver',
            'vacancy',
            'application',
        ]);

        return $this->success(
            new EmployeeResource($employee),
            'Employee created successfully.',
            201
        );
    }

    /**
     * Create a new driver and hire him.
     */
    public function storeWithDriver(
        StoreEmployeeWithDriverRequest $request
    )
    {
        $carrier = auth()->user();

        $employee = DB::transaction(function () use ($request, $carrier) {
            // A driver who already has an account (same phone) is attached, not
            // duplicated; the account itself lives in IziDriver (DriverDirectory D4).
            $registration = app(DriverDirectory::class)->register(
                $request->input('phone_number'),
                $request->input('fio'),
                $request->input('number'),
                $request->input('telegram_chat_id'),
            );
            $driver = $registration->driver;
            // A brand-new driver's driver.updated event comes after this transaction.
            DriverProfile::findOrFetch($driver->id);

            if (! $registration->created) {
                $activeElsewhere = Employee::query()
                    ->where('driver_id', $driver->id)
                    ->where('status', EmployeeStatus::ACTIVE)
                    ->first();
                if ($activeElsewhere) {
                    throw new ApiException(
                        (int) $activeElsewhere->carrier_id === (int) $carrier->id
                            ? 'response.employee.already_active'
                            : 'response.employee.employed_elsewhere',
                        [],
                        422,
                    );
                }
            }

            return Employee::create([
                'carrier_id' => $carrier->id,
                'driver_id' => $driver->id,
                'status' => EmployeeStatus::ACTIVE,

                'employee_number' => $request->input('employee_number') ?: $this->generateEmployeeNumber($carrier),
                'position' => $request->input('position'),
                'employment_type' => $request->input('employment_type'),

                'source' => 'manual',
                'salary' => $request->input('salary'),
                'salary_currency' => $request->input('salary_currency'),
                'pay_period' => $request->input('pay_period'),

                'started_at' => $request->input('started_at'),
                'notes' => $request->input('notes'),
                'meta' => $request->input('meta'),
            ]);
        });

        $employee->load([
            'driver',
        ]);

        return $this->success(
            new EmployeeResource($employee),
            'driver.created',
            201
        );
    }

    public function update(
        UpdateEmployeeRequest $request,
        Employee              $employee
    )
    {
        $carrier = auth()->user();

        if ($employee->carrier_id !== $carrier->id) {
            return $this->error(
                'Employee not found.',
                404
            );
        }
        $data = $request->validated();
        $leaving = isset($data['status'])
            && in_array($data['status'], [EmployeeStatus::ENDED->value, EmployeeStatus::TERMINATED->value], true)
            && $employee->status === EmployeeStatus::ACTIVE;

        DB::transaction(function () use ($employee, $data, $leaving, $carrier) {
            if ($leaving) {
                $data['ended_at'] ??= now()->toDateString();

                // The driver no longer works here, so he gives back this carrier's vehicle.
                VehicleRental::query()
                    ->where('driver_id', $employee->driver_id)
                    ->where('status', VehicleRentalStatus::ACTIVE)
                    ->whereHas('vehicle', fn ($query) => $query->where('carrier_id', $carrier->id))
                    ->update([
                        'status' => VehicleRentalStatus::COMPLETED,
                        'ended_at' => $data['ended_at'],
                    ]);
            }

            $employee->update($data);
        });

        $employee->load([
            'driver',
        ]);

        return $this->success(
            new EmployeeResource($employee),
            'Employee updated successfully.'
        );
    }


    public function destroy(Employee $employee)
    {
        $carrier = auth()->user();

        if ($employee->carrier_id !== $carrier->id) {
            return $this->error(
                'Employee not found.',
                404
            );
        }

        $employee->delete();

        return $this->success(
            null,
            'Employee deleted successfully.'
        );
    }

    public function review(StoreReviewRequest $request, Employee $employee, CreateEmployeeReviewAction $action): JsonResponse
    {
        $carrier = $request->user('carrier');

        if ($employee->carrier_id !== $carrier->id) {
            return $this->error('Employee not found.', 404);
        }

        $review = $action->execute($employee, $carrier, $request->validated());

        return $this->success(
            new ReviewResource($review->load(['reviewer', 'reviewee'])),
            'review.created',
            201
        );
    }

    private function generateEmployeeNumber($carrier): string
    {
        return Employee::generateNumber();
    }
}
