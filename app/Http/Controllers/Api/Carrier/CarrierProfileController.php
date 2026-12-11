<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Application\DTO\Carrier\UpdateCarrierProfileData;
use App\Domain\Carrier\Actions\GetCarrierProfileStatsAction;
use App\Domain\Carrier\Actions\StoreCarrierLocationAction;
use App\Domain\Carrier\Actions\UpdateCarrierLocationAction;
use App\Domain\Carrier\Actions\UpdateCarrierProfileAction;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Models\CarrierContact;
use App\Domain\Carrier\Models\CarrierLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\Carrier\SaveCarrierContactRequest;
use App\Http\Requests\Driver\Carrier\UpdateCarrierLocationRequest;
use App\Http\Requests\Driver\Carrier\StoreCarrierLocationRequest;
use App\Http\Requests\Driver\Carrier\UpdateCarrierProfileRequest;
use App\Http\Resources\Carrier\CarrierResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CarrierProfileController extends Controller
{
    private const WITH = ['locations.contacts', 'logo'];

    /** The profile page: the carrier with offices and contacts, plus all-time stats. */
    public function show(Request $request, GetCarrierProfileStatsAction $stats): JsonResponse
    {
        $carrier = $request->user('carrier');

        return $this->success([
            ...(new CarrierResource($this->loaded($carrier)))->resolve($request),
            'stats' => $stats->execute($carrier),
        ], 'success');
    }

    public function update(
        UpdateCarrierProfileRequest $request,
        UpdateCarrierProfileAction $action,
    ): JsonResponse {
        $carrier = $request->user('carrier');

        $dto = UpdateCarrierProfileData::fromArray(
            $request->validated(),
            $request->file('logo')
        );
        $carrier = $action->execute($carrier, $dto);

        // A new password signs out every other session.
        if ($dto->changesPassword()) {
            $current = $request->user('carrier')->currentAccessToken();
            $carrier->tokens()->when($current?->id, fn ($q, $id) => $q->whereKeyNot($id))->delete();
        }

        return $this->success(
            new CarrierResource($this->loaded($carrier)),
            'success'
        );
    }

    public function storeLocation(
        StoreCarrierLocationRequest $request,
        StoreCarrierLocationAction $action,
    ): JsonResponse {
        $carrier = $request->user('carrier');

        $action->execute($carrier, $request->validated());

        return $this->success(
            new CarrierResource($this->loaded($carrier)),
            'success'
        );
    }

    public function updateLocation(
        UpdateCarrierLocationRequest $request,
        CarrierLocation $location,
        UpdateCarrierLocationAction $action,
    ): JsonResponse {
        $carrier = $request->user('carrier');

        abort_unless($location->carrier_id === $carrier->id, 404);

        $action->execute($carrier, $location, $request->validated());

        return $this->success(
            new CarrierResource($this->loaded($carrier)),
            'success'
        );
    }

    public function destroyLocation(
        Request $request,
        CarrierLocation $location,
    ): JsonResponse {
        $carrier = $request->user('carrier');

        abort_unless($location->carrier_id === $carrier->id, 404);

        DB::transaction(function () use ($carrier, $location) {
            $location->delete();

            // Keep one primary office while any are left.
            if ($location->is_primary) {
                $carrier->locations()->orderBy('id')->first()?->update(['is_primary' => true]);
            }
        });

        return $this->success(
            new CarrierResource($this->loaded($carrier)),
            'success'
        );
    }
    public function storeContact(SaveCarrierContactRequest $request, CarrierLocation $location): JsonResponse
    {
        $carrier = $request->user('carrier');
        abort_unless($location->carrier_id === $carrier->id, 404);

        DB::transaction(function () use ($location, $request) {
            $data = $request->validated();
            if (! empty($data['is_primary']) || ! $location->contacts()->exists()) {
                $location->contacts()->update(['is_primary' => false]);
                $data['is_primary'] = true;
            }
            $location->contacts()->create($data);
        });

        return $this->success(new CarrierResource($this->loaded($carrier)), 'success', 201);
    }

    public function updateContact(SaveCarrierContactRequest $request, CarrierContact $contact): JsonResponse
    {
        $carrier = $request->user('carrier');
        $location = $this->contactLocation($carrier, $contact);

        DB::transaction(function () use ($location, $contact, $request) {
            $data = $request->validated();
            if (! empty($data['is_primary'])) {
                $location->contacts()->whereKeyNot($contact->id)->update(['is_primary' => false]);
            }
            $contact->update($data);
        });

        return $this->success(new CarrierResource($this->loaded($carrier)), 'success');
    }

    public function destroyContact(Request $request, CarrierContact $contact): JsonResponse
    {
        $carrier = $request->user('carrier');
        $location = $this->contactLocation($carrier, $contact);

        DB::transaction(function () use ($location, $contact) {
            $contact->delete();
            if ($contact->is_primary) {
                $location->contacts()->orderBy('id')->first()?->update(['is_primary' => true]);
            }
        });

        return $this->success(new CarrierResource($this->loaded($carrier)), 'success');
    }

    /** Another carrier's contact is reported as missing. */
    private function contactLocation(Carrier $carrier, CarrierContact $contact): CarrierLocation
    {
        $location = CarrierLocation::query()->find($contact->carrier_location_id);
        abort_unless($location && $location->carrier_id === $carrier->id, 404);

        return $location;
    }

    private function loaded(Carrier $carrier): Carrier
    {
        return $carrier->fresh()
            ->load(self::WITH)
            ->loadCount([
                'vehicles' => fn ($q) => $q->where('status', '!=', 'sold'),
                'employees' => fn ($q) => $q->where('status', 'active'),
            ]);
    }
}
