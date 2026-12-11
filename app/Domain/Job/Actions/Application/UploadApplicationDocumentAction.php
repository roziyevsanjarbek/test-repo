<?php

namespace App\Domain\Job\Actions\Application;

use App\Contracts\Drivers\DriverFiles;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Enums\ApplicationDocumentStatus;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Domain\Job\Support\ApplicationDocumentFiles;
use App\Domain\Job\Support\ApplicationGuard;
use App\Domain\Job\Support\VacancyNotifier;
use App\Exceptions\ApiException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;

/**
 * The driver answers a document request: with a new file, or with one of
 * their own documents already on file (e.g. the passport sent for
 * verification). A new file is stored as `vacancy_<type>`, so it never
 * counts as a verification document.
 */
class UploadApplicationDocumentAction
{
    public function __construct(
        private readonly DriverFiles $files,
        private readonly VacancyNotifier $notifier,
    ) {}

    /** @param  int|UploadedFile  $file  a new upload, or the id of one of the driver's files */
    public function execute(VacancyApplicationDocument $document, DriverProfile $driver, int|UploadedFile $file): VacancyApplicationDocument
    {
        $application = $document->application;

        ApplicationGuard::driverOwns($application, $driver);
        ApplicationGuard::active($application);

        if (! in_array($document->status, [ApplicationDocumentStatus::REQUESTED, ApplicationDocumentStatus::RETURNED], true)) {
            throw new ApiException('response.vacancy_application.document_not_expected', [
                'status' => $document->status->value,
            ], 422);
        }

        if (is_int($file)) {
            $file = $this->files->many([$file])[$file] ?? throw (new ModelNotFoundException)->setModel('driver_files', [$file]);
            if ($file->driverId !== (int) $driver->id || $file->status === 'rejected') {
                throw new AuthorizationException('Forbidden.');
            }
        } else {
            // `vacancy_<type>`: never counted as a verification document.
            $file = $this->files->store($driver->id, $file, 'vacancy_'.$document->type->value);
        }

        $document->update([
            'driver_file_id' => $file->id,
            'status' => ApplicationDocumentStatus::UPLOADED,
            'uploaded_at' => now(),
            'reviewed_at' => null,
        ]);

        $this->notifier->documentUploaded($application, $document);

        $document = $document->fresh();
        ApplicationDocumentFiles::on($document);

        return $document;
    }
}
