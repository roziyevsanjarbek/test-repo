<?php

namespace App\Application\DTO\Admin;

use Illuminate\Http\UploadedFile;

final class UpdateCarrierData
{
    public function __construct(
        public readonly ?string $company_name = null,
        public readonly ?string $tin = null,
        public readonly ?string $state_incorporated = null,
        public readonly ?string $website = null,
        public readonly ?string $business_started_at = null,
        public readonly ?string $email = null,
        public readonly ?string $username = null,
        public readonly ?string $password = null,
        public readonly ?UploadedFile $logo = null,
    ) {
    }

    public static function fromArray(array $data, ?UploadedFile $logo = null): self
    {
        return new self(
            company_name: $data['company_name'] ?? null,
            tin: $data['tin'] ?? null,
            state_incorporated: $data['state_incorporated'] ?? null,
            website: $data['website'] ?? null,
            business_started_at: $data['business_started_at'] ?? null,
            email: $data['email'] ?? null,
            username: $data['username'] ?? null,
            password: $data['password'] ?? null,
            logo: $logo,
        );
    }

    public function toUpdateArray(): array
    {
        return array_filter([
            'company_name' => $this->company_name,
            'tin' => $this->tin,
            'state_incorporated' => $this->state_incorporated,
            'website' => $this->website,
            'business_started_at' => $this->business_started_at,
            'email' => $this->email,
            'username' => $this->username,
        ], static fn ($value) => $value !== null);
    }
}