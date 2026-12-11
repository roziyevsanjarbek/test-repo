<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Drivers\DriverFile;
use App\Contracts\Drivers\DriverFiles;
use App\Support\Internal\DriverWire;
use Illuminate\Http\UploadedFile;

/** DriverFiles over IziDriver's internal API (D7): the files stay in IziDriver. */
class HttpDriverFiles implements DriverFiles
{
    public function __construct(private readonly IziDriverClient $izidriver) {}

    public function store(int $driverId, UploadedFile $file, string $type): DriverFile
    {
        $data = $this->izidriver->upload("drivers/{$driverId}/files", ['type' => $type], ['file' => $file]);

        if (! is_array($data)) {
            throw new IziDriverUnavailable("IziDriver did not store a file of driver {$driverId}");
        }

        return DriverWire::toFile($data);
    }

    public function find(int $driverId, int $fileId): ?DriverFile
    {
        $data = $this->izidriver->get("drivers/{$driverId}/files/{$fileId}");

        return is_array($data) ? DriverWire::toFile($data) : null;
    }

    public function many(array $fileIds): array
    {
        $fileIds = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        if ($fileIds === []) {
            return [];
        }

        $out = [];
        foreach ((array) $this->izidriver->post('driver-files/batch', ['ids' => $fileIds]) as $file) {
            $file = DriverWire::toFile($file);
            $out[$file->id] = $file;
        }

        return $out;
    }
}
