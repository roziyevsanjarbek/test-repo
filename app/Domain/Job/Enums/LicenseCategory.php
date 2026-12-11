<?php

namespace App\Domain\Job\Enums;

/**
 * Driving licence categories relevant to freight and passenger transport
 * (vacancies.license_categories, driver_resumes.license_categories).
 */
enum LicenseCategory: string
{
    case B = 'B';
    case BE = 'BE';
    case C = 'C';
    case C1 = 'C1';
    case CE = 'CE';
    case C1E = 'C1E';
    case D = 'D';
    case DE = 'DE';
}
