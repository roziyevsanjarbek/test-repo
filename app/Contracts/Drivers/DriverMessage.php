<?php

namespace App\Contracts\Drivers;

/**
 * D9: a notification for a driver. Only keys and plain values, so it can be
 * sent over HTTP; IziDriver renders it in the driver's own language.
 */
final readonly class DriverMessage
{
    /**
     * @param  string  $subjectType  morph alias of what it is about (`cargo_trip_job`, `vacancy`…)
     * @param  array<string, scalar|null>  $params  replacements as they are
     * @param  array<string, string>  $translatedParams  replacements given as translation keys,
     *                                                   rendered in the driver's language
     */
    public function __construct(
        public string $subjectType,
        public int $subjectId,
        public string $type,
        public string $titleKey,
        public string $messageKey,
        public array $params = [],
        public array $translatedParams = [],
    ) {}
}
