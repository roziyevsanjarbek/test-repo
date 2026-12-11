<?php

namespace App\Infrastructure\Standalone;

use App\Contracts\Drivers\DriverFile;
use App\Contracts\Drivers\DriverFiles;
use Illuminate\Http\UploadedFile;

/** DriverFiles of a standalone IziCarrier: drivers without the app upload nothing. */
class StandaloneDriverFiles implements DriverFiles
{
    public function store(int $driverId, UploadedFile $file, string $type): DriverFile
    {
        throw new NeedsIziDriver('Driver files are uploaded in the driver app.');
    }

    public function find(int $driverId, int $fileId): ?DriverFile
    {
        return null;
    }

    public function many(array $fileIds): array
    {
        return [];
    }
}
