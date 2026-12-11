<?php

namespace App\Http\Requests\Api\Review;

use App\Domain\Review\Enums\ReviewReportReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(ReviewReportReason::values())],
            'details' => ['nullable', 'string', 'max:2000', 'required_if:reason,other'],
        ];
    }
}
