<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
            'doc_type' => ['required', Rule::enum(DocumentType::class)],
        ];
    }
}
