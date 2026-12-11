<?php

namespace App\Domain\Carrier\Actions;

use App\Application\DTO\Carrier\UpdateCarrierProfileData;
use App\Domain\Carrier\Models\Carrier;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Support\Facades\DB;

class UpdateCarrierProfileAction
{
    public function __construct(
        protected FileStorage $fileStorage,
    ) {
    }

    public function execute(Carrier $carrier, UpdateCarrierProfileData $dto): Carrier
    {
        return DB::transaction(function () use ($carrier, $dto) {
            $carrier->update($dto->toUpdateArray());

            // Read from the database, not the cached relation, which may predate an earlier upload.
            $current = $carrier->logo()->first();

            if ($current && ($dto->logo || $dto->removeLogo)) {
                $this->fileStorage->delete($current->path, $current->disk);
                $current->delete();
            }

            if ($dto->logo) {
                $file = $this->fileStorage->store(
                    $dto->logo,
                    'carriers/logos'
                );

                $carrier->logo()->create([
                    'name' => $file['name'],
                    'path' => $file['path'],
                    'disk' => $file['disk'],
                    'mime_type' => $file['mime_type'],
                    'size' => $file['size'],
                ]);
            }

            return $carrier->fresh();
        });
    }
}