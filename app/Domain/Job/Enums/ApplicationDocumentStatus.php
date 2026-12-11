<?php

namespace App\Domain\Job\Enums;

enum ApplicationDocumentStatus: string
{
    /** Asked of the driver, nothing uploaded yet. */
    case REQUESTED = 'requested';
    /** Uploaded by the driver, waiting for the carrier. */
    case UPLOADED = 'uploaded';
    case APPROVED = 'approved';
    /** Sent back to the driver with a comment; they upload again. */
    case RETURNED = 'returned';
}
