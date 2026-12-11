<?php

namespace App\Support\Internal;

use App\Contracts\Drivers\DriverFile;
use App\Contracts\Drivers\DriverMessage;
use App\Contracts\Drivers\DriverPosition;
use App\Contracts\Drivers\DriverResumeData;
use App\Contracts\Drivers\DriverSnapshot;
use Illuminate\Support\Carbon;

/**
 * The JSON shape of the App\Contracts\Drivers values on the internal API
 * (internal-api.md §2): IziDriver writes them, IziCarrier reads them back.
 */
final class DriverWire
{
    public static function snapshot(DriverSnapshot $driver): array
    {
        return [
            'id' => $driver->id,
            'fio' => $driver->fio,
            'phone_number' => $driver->phoneNumber,
            'language' => $driver->language,
            'is_verified' => $driver->isVerified,
        ];
    }

    public static function toSnapshot(array $data): DriverSnapshot
    {
        return new DriverSnapshot(
            id: (int) $data['id'],
            fio: $data['fio'] ?? null,
            phoneNumber: $data['phone_number'] ?? null,
            language: $data['language'] ?? null,
            isVerified: $data['is_verified'] ?? null,
        );
    }

    public static function file(DriverFile $file): array
    {
        return [
            'id' => $file->id,
            'driver_id' => $file->driverId,
            'type' => $file->type,
            'status' => $file->status,
            'name' => $file->name,
            'mime_type' => $file->mimeType,
            'extension' => $file->extension,
            'url' => $file->url,
        ];
    }

    public static function toFile(array $data): DriverFile
    {
        return new DriverFile(
            id: (int) $data['id'],
            driverId: (int) $data['driver_id'],
            type: (string) $data['type'],
            status: $data['status'] ?? null,
            name: $data['name'] ?? null,
            mimeType: $data['mime_type'] ?? null,
            extension: $data['extension'] ?? null,
            url: $data['url'] ?? null,
        );
    }

    public static function resume(DriverResumeData $resume): array
    {
        return [
            'driver_id' => $resume->driverId,
            'license_categories' => $resume->licenseCategories,
            'experience_years' => $resume->experienceYears,
            'rendered' => $resume->rendered,
        ];
    }

    public static function toResume(array $data): DriverResumeData
    {
        return new DriverResumeData(
            driverId: (int) $data['driver_id'],
            licenseCategories: $data['license_categories'] ?? null,
            experienceYears: isset($data['experience_years']) ? (int) $data['experience_years'] : null,
            rendered: (array) ($data['rendered'] ?? []),
        );
    }

    public static function position(DriverPosition $position): array
    {
        return [
            'latitude' => $position->latitude,
            'longitude' => $position->longitude,
            'recorded_at' => $position->recordedAt?->toIso8601String(),
        ];
    }

    public static function toPosition(array $data): DriverPosition
    {
        return new DriverPosition(
            latitude: (float) $data['latitude'],
            longitude: (float) $data['longitude'],
            recordedAt: isset($data['recorded_at']) ? Carbon::parse($data['recorded_at'])->setTimezone(config('app.timezone')) : null,
        );
    }

    public static function message(DriverMessage $message): array
    {
        return [
            'subject_type' => $message->subjectType,
            'subject_id' => $message->subjectId,
            'type' => $message->type,
            'title_key' => $message->titleKey,
            'message_key' => $message->messageKey,
            'params' => $message->params,
            'translated_params' => $message->translatedParams,
        ];
    }

    public static function toMessage(array $data): DriverMessage
    {
        return new DriverMessage(
            subjectType: (string) $data['subject_type'],
            subjectId: (int) $data['subject_id'],
            type: (string) $data['type'],
            titleKey: (string) $data['title_key'],
            messageKey: (string) $data['message_key'],
            params: (array) ($data['params'] ?? []),
            translatedParams: (array) ($data['translated_params'] ?? []),
        );
    }
}
