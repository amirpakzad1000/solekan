<?php

declare(strict_types=1);

namespace Eventing\Events;

use Eventing\Contracts\DomainEvent;
use Eventing\Contracts\IntegrationEvent;

abstract class BaseIntegrationEvent implements IntegrationEvent, DomainEvent
{
    private readonly string $eventId;
    public readonly \DateTimeImmutable $occurredAt;
    private readonly array $metadata;

    public function __construct(
        private readonly array $payload,
        private readonly int $version = 1,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        $this->eventId = $eventId ?? self::generateId();
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();

        $this->metadata = $metadata ?? [
            'trace_id' => self::generateId(),
            'correlation_id' => self::generateId(),
            'source' => static::class,
        ];
    }

    private static function generateId(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function payload(): array
    {
        return $this->payload;
    }

    public function toPayload(): array
    {
        return $this->payload;
    }

    public function version(): int
    {
        return $this->version;
    }

    public function metadata(): array
    {
        return $this->metadata;
    }

    public function toArray(): array
    {
        return [
            'event_name'  => static::eventName(),
            'event_id'    => $this->eventId,
            'version'     => $this->version,
            'occurred_at' => $this->occurredAt->format(DATE_ATOM),
            'payload'     => $this->payload,
            'metadata'    => $this->metadata,
        ];
    }

    abstract public static function eventName(): string;

    abstract public static function eventVersion(): int;
}
