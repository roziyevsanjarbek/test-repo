<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidCmrFile implements ValidationRule
{
    private const MIN_BYTES = 5120;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        if ($value->getSize() < self::MIN_BYTES) {
            $fail('CMR fayl hajmi juda kichik — fayl to\'liq yuklanmagan yoki bo\'sh bo\'lishi mumkin.');

            return;
        }

        if (in_array($value->getMimeType(), ['image/jpeg', 'image/png'], true)
            && @getimagesize($value->getPathname()) === false) {
            $fail('CMR fayl buzilgan yoki haqiqiy rasm emas.');
        }
    }
}
