<?php

namespace App\Contracts\Drivers;

/**
 * D6: a driver's resume. `rendered` is exactly what the API shows under
 * `driver.resume`; the raw fields are for logic such as the match score,
 * which tells "categories not filled in" (null) from "none" ([]).
 */
final readonly class DriverResumeData
{
    /**
     * @param  list<string>|null  $licenseCategories
     * @param  array<string, mixed>  $rendered
     */
    public function __construct(
        public int $driverId,
        public ?array $licenseCategories,
        public ?int $experienceYears,
        public array $rendered,
    ) {}
}
