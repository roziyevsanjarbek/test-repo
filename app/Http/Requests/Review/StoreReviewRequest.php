<?php

namespace App\Http\Requests\Review;

use App\Domain\Review\Enums\ReviewCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared validation for every Client/Carrier/Driver review-creation endpoint
 * (Client<->Driver, Client<->Carrier, Driver<->Carrier) — the
 * reviewer/reviewee/reviewable are always resolved server-side from the
 * authenticated actor and the route-bound relationship, never from the
 * request body.
 *
 * Category keys are checked here only for being real categories. WHICH of
 * them apply depends on who turns out to be the reviewee, which this request
 * cannot know — CreateReviewAction drops the inapplicable ones once the
 * reviewee is resolved.
 */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],

            // Optional per-aspect scores alongside the overall rating, e.g.
            // {"punctuality": 5, "communication": 4}.
            'categories' => ['sometimes', 'array'],
            'categories.*' => ['integer', 'between:1,5'],

            'comment' => ['nullable', 'string', 'max:1000'],
            'is_anonymous' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $known = ReviewCategory::values();

            foreach (array_keys((array) $this->input('categories', [])) as $key) {
                if (! in_array($key, $known, true)) {
                    $validator->errors()->add("categories.{$key}", "Unknown review category '{$key}'.");
                }
            }
        });
    }
}
