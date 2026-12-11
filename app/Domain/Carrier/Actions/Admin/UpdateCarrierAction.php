<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Application\DTO\Admin\UpdateCarrierData;
use App\Domain\Carrier\Models\Carrier;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UpdateCarrierAction
{
    public function __construct(
        protected FileStorage $fileStorage,
    ) {
    }

    public function execute(Carrier $carrier, UpdateCarrierData $dto): Carrier
{
    return DB::transaction(function () use ($carrier, $dto) {

        $updateData = $dto->toUpdateArray();

        if (! empty($dto->password)) {
            $updateData['password'] = Hash::make($dto->password);
        }

        $carrier->update($updateData);

        if ($dto->logo) {
            if ($carrier->logo) {
                $this->fileStorage->delete(
                    $carrier->logo->path,
                    $carrier->logo->disk,
                );

                $carrier->logo()->delete();
            }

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