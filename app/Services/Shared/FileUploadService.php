<?php

namespace App\Services\Shared;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    /**
     * Bitta faylni yuklash
     */
    public function upload(
        UploadedFile $file,
        string       $folder,
        string       $disk = 'public'
    ): string
    {

        // Unikal nom
        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Saqlash
        $path = $file->storeAs($folder, $fileName, $disk);

        return $path;
    }

    /**
     * Ko‘p faylni yuklash
     */
    public function uploadMultiple(
        array  $files,
        string $folder,
        string $disk = 'public'
    ): array
    {

        $paths = [];

        foreach ($files as $file) {

            if ($file instanceof UploadedFile && $file->isValid()) {
                $paths[] = $this->upload($file, $folder, $disk);
            }
        }

        return $paths;
    }

    /**
     * Faylni o‘chirish
     */
    public function delete(string $path, string $disk = 'public'): void
    {
        Storage::disk($disk)->delete($path);
    }
}
