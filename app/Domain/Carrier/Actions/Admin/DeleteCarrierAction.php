<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\Carrier\Models\Carrier;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Support\Facades\DB;

class DeleteCarrierAction
{
    public function __construct(
        protected FileStorage $fileStorage,
    ) {
    }

    public function execute(Carrier $carrier): void
    {
        DB::transaction(function () use ($carrier) {
            if ($carrier->logo instanceof Attachment) {
                $this->fileStorage->delete(
                    $carrier->logo->path,
                    $carrier->logo->disk,
                );

                $carrier->logo()->delete();
            }

            $carrier->delete();
        });
    }
}