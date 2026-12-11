<?php

namespace App\Domain\Carrier\Drivers;

/**
 * A driver's avatar as IziDriver reported it (driver_profiles.avatar_file).
 * Reads like an Attachment where carrier resources need one: url(),
 * mime_type, size — so AttachmentResource renders it unchanged.
 */
final readonly class DriverAvatar
{
    public function __construct(
        private string $url,
        public ?string $mime_type,
        public ?int $size,
    ) {}

    public static function from(?array $file): ?self
    {
        if (! is_array($file) || empty($file['url'])) {
            return null;
        }

        return new self((string) $file['url'], $file['mime_type'] ?? null, isset($file['size']) ? (int) $file['size'] : null);
    }

    public function url(): string
    {
        return $this->url;
    }
}
