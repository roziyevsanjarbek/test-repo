<?php
// app/Http/Requests/SavedSearch/StoreSavedSearchRequest.php

namespace App\Http\Requests\LogiHub\SavedSearch;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSavedSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search_type' => ['required', Rule::in(['transport_offer'])],
            'from_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'name' => ['nullable', 'string', 'max:255'],

            'filters' => ['nullable', 'array'],
            'filters.transport_type_id' => ['nullable', 'uuid', 'exists:transport_types,id'],
            'filters.min_price' => ['nullable', 'numeric', 'min:0'],
            'filters.max_price' => ['nullable', 'numeric', 'min:0', 'gte:filters.min_price'],
            'filters.min_weight' => ['nullable', 'numeric', 'min:0'],
            'filters.max_weight' => ['nullable', 'numeric', 'min:0', 'gte:filters.min_weight'],

            'notify_push' => ['nullable', 'boolean'],
            'notify_telegram' => ['nullable', 'boolean'],
        ];
    }
}
