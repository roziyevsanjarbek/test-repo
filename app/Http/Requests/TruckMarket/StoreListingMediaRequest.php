<?php

namespace App\Http\Requests\TruckMarket;

use App\Domain\TruckMarket\Enums\MediaCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,3gp', 'max:51200'],
            'category' => ['required', Rule::enum(MediaCategory::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
