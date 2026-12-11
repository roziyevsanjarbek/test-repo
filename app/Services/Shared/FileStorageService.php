<?php


namespace App\Services\Shared;


use App\Exceptions\ApiException;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;

// app/Services/FileStorageService.php

class FileStorageService
{
    /**
     * @param Model $parent — har qanday model (KazEpi, Uzepi, va h.k.)
     * @param array $documents — [['type' => ..., 'file' => UploadedFile], ...]
     * @param string $folder — "services/kazepi", "services/uzepi"
     * @param class-string<BackedEnum>|null $enumClass
     * @throws ApiException
     */
    public function bulkStore(
        Model   $parent,
        array   $documents,
        string  $folder,
        ?string $enumClass = null,
    ): void
    {
        $records = [];
        $now = now();

        foreach ($documents as $doc) {
            $type = $doc['type'] ?? null;
            $file = $doc['file'] ?? null;

            if (!$type || !$file) {
                throw new ApiException('response.file.type_or_file_is_missing', [], 422);
            }

            $typeValue = $enumClass
                ? $enumClass::from($type)->value
                : $type;
            $path = $file->store("{$folder}/{$type}", 'public');

            $records[] = [
                'fileable_id' => $parent->id,
                'fileable_type' => $parent->getMorphClass(),

                'file_name' => $file->getClientOriginalName(),
                'path' => $path,
                'type' => $typeValue,
                'extension' => $file->getClientOriginalExtension(),
                'mime_type' => $file->getMimeType(),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $parent->files()->insert($records);
    }


    public function bulkStoreSimple(
        Model  $parent,
        array  $files,
        string $folder,
        string $type,
    ): void
    {
        if (empty($files)) return;

        $now = now();
        $records = [];

        foreach ($files as $file) {
            $path = $file->store($folder . '/' . $type, 'public');
            $records[] = [
                'fileable_id' => $parent->id,
                'fileable_type' => $parent->getMorphClass(),
                'path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'type' => $type,
                'extension' => $file->getClientOriginalExtension(),
                'mime_type' => $file->getMimeType(),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $parent->files()->insert($records);
    }

}
