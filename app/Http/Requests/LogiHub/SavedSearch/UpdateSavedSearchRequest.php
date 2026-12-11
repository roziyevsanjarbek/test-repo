<?php
// app/Http/Requests/SavedSearch/UpdateSavedSearchRequest.php

namespace App\Http\Requests\LogiHub\SavedSearch;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSavedSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'name' => ['nullable', 'string', 'max:255'],

            'filters' => ['nullable', 'array'],
            'filters.transport_type_id' => ['nullable', 'uuid', 'exists:transport_types,id'],
            'filters.min_price' => ['nullable', 'numeric', 'min:0'],
            'filters.max_price' => ['nullable', 'numeric', 'min:0'],
            'filters.min_weight' => ['nullable', 'numeric', 'min:0'],
            'filters.max_weight' => ['nullable', 'numeric', 'min:0'],

            'notify_push' => ['nullable', 'boolean'],
            'notify_telegram' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
