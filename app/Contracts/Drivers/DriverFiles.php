<?php

namespace App\Contracts\Drivers;

use Illuminate\Http\UploadedFile;

/**
 * D7: files that live in IziDriver's storage, which carriers may see — the
 * documents a driver hands in for a vacancy application.
 */
interface DriverFiles
{
    public function store(int $driverId, UploadedFile $file, string $type): DriverFile;

    /** The driver's own file, or null if it is not theirs or does not exist. */
    public function find(int $driverId, int $fileId): ?DriverFile;

    /**
     * @param  list<int>  $fileIds
     * @return array<int, DriverFile> keyed by file id
     */
    public function many(array $fileIds): array;
}
