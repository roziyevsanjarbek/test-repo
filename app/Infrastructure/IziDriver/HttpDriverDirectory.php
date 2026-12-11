<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Drivers\DriverDirectory;
use App\Contracts\Drivers\DriverPosition;
use App\Contracts\Drivers\DriverRegistration;
use App\Contracts\Drivers\DriverSnapshot;
use App\Support\Internal\DriverWire;
use Illuminate\Support\Facades\App;

/** DriverDirectory over IziDriver's internal API (D1–D8, D11). */
class HttpDriverDirectory implements DriverDirectory
{
    public function __construct(private readonly IziDriverClient $izidriver) {}

    public function findByPhone(string $phoneNumber): ?DriverSnapshot
    {
        $data = $this->izidriver->get('drivers/lookup', ['phone' => $phoneNumber]);

        return is_array($data) ? DriverWire::toSnapshot($data) : null;
    }

    public function register(string $phoneNumber, ?string $fio, ?string $number = null, ?string $telegramChatId = null): DriverRegistration
    {
        $data = $this->izidriver->post('drivers', [
            'phone_number' => $phoneNumber,
            'fio' => $fio,
            'number' => $number,
            'telegram_chat_id' => $telegramChatId,
        ]);

        if (! is_array($data) || ! isset($data['driver'])) {
            throw new IziDriverUnavailable('IziDriver did not register the driver');
        }

        return new DriverRegistration(DriverWire::toSnapshot($data['driver']), (bool) ($data['created'] ?? false));
    }

    public function profile(int $driverId): ?array
    {
        $data = $this->izidriver->get("drivers/{$driverId}");

        return is_array($data) ? $data : null;
    }

    public function profiles(int $afterId, int $limit): array
    {
        return array_values((array) $this->izidriver->get('drivers', ['after_id' => $afterId, 'limit' => $limit]));
    }

    public function resumes(array $driverIds): array
    {
        $driverIds = array_values(array_unique(array_map('intval', $driverIds)));
        if ($driverIds === []) {
            return [];
        }

        $out = [];
        foreach ((array) $this->izidriver->post('drivers/resumes', ['ids' => $driverIds, 'locale' => App::getLocale()]) as $resume) {
            $resume = DriverWire::toResume($resume);
            $out[$resume->driverId] = $resume;
        }

        return $out;
    }

    public function latestPosition(int $driverId): ?DriverPosition
    {
        $data = $this->izidriver->get("drivers/{$driverId}/location/latest");

        return is_array($data) ? DriverWire::toPosition($data) : null;
    }

    public function recordPosition(int $driverId, float $latitude, float $longitude): DriverPosition
    {
        $data = $this->izidriver->post("drivers/{$driverId}/location", ['latitude' => $latitude, 'longitude' => $longitude]);

        if (! is_array($data)) {
            throw new IziDriverUnavailable("IziDriver did not record a position of driver {$driverId}");
        }

        return DriverWire::toPosition($data);
    }
}
