<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Enums\ApplicationDocumentStatus;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Domain\Job\Support\ApplicationDocumentFiles;
use App\Domain\Job\Support\ApplicationGuard;
use App\Domain\Job\Support\VacancyNotifier;
use App\Exceptions\ApiException;

/**
 * The carrier approves an uploaded document or sends it back with a comment.
 */
class ReviewApplicationDocumentAction
{
    public function __construct(
        private readonly VacancyNotifier $notifier,
    ) {}

    public function execute(
        VacancyApplicationDocument $document,
        Carrier $carrier,
        ApplicationDocumentStatus $decision,
        ?string $comment = null,
    ): VacancyApplicationDocument {
        $application = $document->application;

        ApplicationGuard::carrierOwns($application, $carrier);
        ApplicationGuard::active($application);

        if (! in_array($decision, [ApplicationDocumentStatus::APPROVED, ApplicationDocumentStatus::RETURNED], true)) {
            throw new ApiException('response.vacancy_application.invalid_document_decision', [], 422);
        }

        if ($document->status !== ApplicationDocumentStatus::UPLOADED) {
            throw new ApiException('response.vacancy_application.document_not_uploaded', [
                'status' => $document->status->value,
            ], 422);
        }

        if ($decision === ApplicationDocumentStatus::RETURNED && blank($comment)) {
            throw new ApiException('response.vacancy_application.return_comment_required', [], 422);
        }

        $document->update([
            'status' => $decision,
            'comment' => $decision === ApplicationDocumentStatus::RETURNED ? $comment : null,
            'reviewed_at' => now(),
        ]);

        if ($decision === ApplicationDocumentStatus::RETURNED) {
            $this->notifier->documentReturned($application, $document);
        }

        $document = $document->fresh();
        ApplicationDocumentFiles::on($document);

        return $document;
    }
}
