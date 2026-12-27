<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\IntegrationEvents;

use Eventing\Support\BaseDomainEvent;

final class SettingUpdatedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $key,
        public readonly string $group,
        public readonly mixed $payload = null,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'setting.updated.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'key'     => $this->key,
            'group'   => $this->group,
            'payload' => $this->payload,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            key:     (string) $payload['key'],
            group:   (string) $payload['group'],
            payload: $payload['payload'] ?? null,
        );
    }
}

