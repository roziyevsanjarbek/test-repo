<?php

namespace App\Contracts\Drivers;

/** D7: a file in the driver's own storage, as IziCarrier may show it. */
final readonly class DriverFile
{
    public function __construct(
        public int $id,
        public int $driverId,
        public string $type,
        public ?string $status,
        public ?string $name,
        public ?string $mimeType,
        public ?string $extension,
        public ?string $url,
    ) {}
}
