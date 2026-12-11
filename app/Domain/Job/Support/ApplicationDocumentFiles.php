<?php

namespace App\Domain\Job\Support;

use App\Contracts\Drivers\DriverFiles;
use App\Domain\Job\Models\VacancyApplicationDocument;

/**
 * Puts the uploaded file (DriverFiles D7 — it lives in the driver's storage)
 * on each application document as the `file` relation, in one call for the
 * whole list — what `->with('documents.file')` used to do.
 */
class ApplicationDocumentFiles
{
    public function __construct(private readonly DriverFiles $files) {}

    /** @param  VacancyApplicationDocument|iterable<VacancyApplicationDocument>|null  $documents */
    public function attach(VacancyApplicationDocument|iterable|null $documents): void
    {
        $documents = $documents instanceof VacancyApplicationDocument ? [$documents] : ($documents ?? []);
        $list = [];
        foreach ($documents as $document) {
            $list[] = $document;
        }

        $files = $this->files->many(array_filter(array_map(fn ($d) => (int) $d->driver_file_id, $list)));
        foreach ($list as $document) {
            $document->setRelation('file', $document->driver_file_id ? ($files[(int) $document->driver_file_id] ?? null) : null);
        }
    }

    public static function on(VacancyApplicationDocument|iterable|null $documents): void
    {
        app(self::class)->attach($documents);
    }
}
