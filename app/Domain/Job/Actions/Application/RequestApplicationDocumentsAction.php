<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Job\Enums\ApplicationDocumentStatus;
use App\Domain\Job\Enums\ApplicationDocumentType;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Domain\Job\Support\ApplicationGuard;
use Illuminate\Support\Collection;

/**
 * Asks the applicant for documents. A document already asked for keeps its
 * state (an approved one is not asked again).
 */
class RequestApplicationDocumentsAction
{
    /**
     * @param  array<int, string|ApplicationDocumentType>  $types
     * @return Collection<int, VacancyApplicationDocument> the newly requested documents
     */
    public function execute(VacancyApplication $application, array $types): Collection
    {
        ApplicationGuard::active($application);

        return collect($types)
            ->map(fn ($type) => $type instanceof ApplicationDocumentType ? $type : ApplicationDocumentType::tryFrom((string) $type))
            ->filter()
            ->unique(fn (ApplicationDocumentType $type) => $type->value)
            ->map(fn (ApplicationDocumentType $type) => VacancyApplicationDocument::query()->firstOrCreate(
                ['vacancy_application_id' => $application->getKey(), 'type' => $type],
                ['status' => ApplicationDocumentStatus::REQUESTED],
            ))
            ->filter(fn (VacancyApplicationDocument $document) => $document->wasRecentlyCreated)
            ->values();
    }
}
