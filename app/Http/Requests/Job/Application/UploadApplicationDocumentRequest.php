<?php

namespace App\Http\Requests\Job\Application;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A new file, or the id of one of the driver's own documents already on file.
 */
class UploadApplicationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('driver')->check();
    }

    public function rules(): array
    {
        return [
            'file' => ['required_without:driver_file_id', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
            'driver_file_id' => ['required_without:file', 'integer'],
        ];
    }
}
