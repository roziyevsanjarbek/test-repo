<?php

namespace App\Domain\Job\Enums;

enum VacancyStatus: string
{
    case STATUS_DRAFT = 'draft';
    case STATUS_PUBLISHED = 'published';
    case STATUS_CLOSED = 'closed';

}