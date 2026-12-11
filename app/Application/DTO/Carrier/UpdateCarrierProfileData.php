<?php

namespace App\Application\DTO\Carrier;

use Illuminate\Http\UploadedFile;

/**
 * Only the fields the request actually sent are changed, so a nullable one
 * (website, state of incorporation, start date) can be cleared with null
 * and a field left out keeps its value.
 */
final class UpdateCarrierProfileData
{
    private const EDITABLE = [
        'company_name',
        'state_incorporated',
        'website',
        'business_started_at',
        'email',
        'username',
        'password',
    ];

    public function __construct(
        public readonly array $fields = [],
        public readonly ?UploadedFile $logo = null,
        public readonly bool $removeLogo = false,
    ) {}

    public static function fromArray(
        array $data,
        ?UploadedFile $logo = null,
    ): self {
        return new self(
            fields: array_intersect_key($data, array_flip(self::EDITABLE)),
            logo: $logo,
            removeLogo: (bool) ($data['remove_logo'] ?? false),
        );
    }

    /** The model's `hashed` cast hashes the password. */
    public function toUpdateArray(): array
    {
        $fields = $this->fields;
        if (array_key_exists('password', $fields) && ! $fields['password']) {
            unset($fields['password']);
        }

        return $fields;
    }

    public function changesPassword(): bool
    {
        return ! empty($this->fields['password']);
    }
}
