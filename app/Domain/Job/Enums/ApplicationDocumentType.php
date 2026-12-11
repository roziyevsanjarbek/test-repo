<?php

namespace App\Domain\Job\Enums;

/**
 * Documents a vacancy can require of an applicant (`vacancies.required_documents`).
 */
enum ApplicationDocumentType: string
{
    case PASSPORT = 'passport';
    case DRIVING_LICENSE = 'driving_license';
    case MEDICAL_CERTIFICATE = 'medical_certificate';
    case CRIMINAL_RECORD = 'criminal_record';
    case INTERNATIONAL_LICENSE = 'international_license';
    case ADR_CERTIFICATE = 'adr_certificate';
}
