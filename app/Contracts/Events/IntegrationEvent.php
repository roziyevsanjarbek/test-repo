<?php

namespace App\Contracts\Events;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * One event sent between IziDriver and IziCarrier (internal-api.md §4):
 * driver.updated, driver.deleted, later chat.message_created and others.
 *
 * `id` makes a repeated delivery recognisable; `occurredAt` lets a receiver
 * ignore an older event that arrives after a newer one.
 */
final readonly class IntegrationEvent
{
    public function __construct(
        public string $id,
        public string $type,
        public CarbonImmutable $occurredAt,
        public array $payload,
    ) {}

    public static function make(string $type, array $payload): self
    {
        return new self((string) Str::uuid(), $type, CarbonImmutable::now(), $payload);
    }

    public function toArray(): array
    {
        return [
            'event_id' => $this->id,
            'type' => $this->type,
            'occurred_at' => $this->occurredAt->utc()->format('Y-m-d\TH:i:s.u\Z'),
            'payload' => $this->payload,
        ];
    }

    public static function fromArray(array $data): self
    {
        foreach (['event_id', 'type', 'occurred_at'] as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key]) || $data[$key] === '') {
                throw new InvalidArgumentException("Integration event without {$key}");
            }
        }
        if (! Str::isUuid($data['event_id'])) {
            throw new InvalidArgumentException('Integration event_id must be a uuid');
        }

        return new self($data['event_id'], $data['type'], CarbonImmutable::parse($data['occurred_at']), (array) ($data['payload'] ?? []));
    }
}
