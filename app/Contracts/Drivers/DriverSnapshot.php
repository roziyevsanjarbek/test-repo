<?php

namespace App\Contracts\Drivers;

/**
 * The short copy of a driver that IziCarrier may hold (internal API D1–D4).
 * PINFL, documents, passport and location history are never part of it.
 */
final readonly class DriverSnapshot
{
    public function __construct(
        public int $id,
        public ?string $fio,
        public ?string $phoneNumber,
        public ?string $language = null,
        public ?string $isVerified = null,
    ) {}
}
