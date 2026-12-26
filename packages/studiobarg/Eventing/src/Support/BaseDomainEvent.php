<?php

declare(strict_types=1);

namespace Eventing\Support;

use Eventing\Contracts\DomainEvent;

/**
 * Base class for ALL domain/integration events
 * Immutable + deterministic + envelope-friendly
 */
abstract class BaseDomainEvent implements DomainEvent
{
    public readonly string $eventId;
    public readonly \DateTimeImmutable $occurredAt;

    public function __construct(
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null
    ) {
        $this->eventId    = $eventId ?? self::generateUuid();
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
    }

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public static function generateUuid(): string
    {
        return bin2hex(random_bytes(16));
    }

    // ------------------------------
    // Child-specific implementation
    // ------------------------------

    abstract public function toPayload(): array;
    abstract public static function fromPayload(array $payload): static;
    abstract public static function eventVersion(): int;
    abstract public static function eventName(): string;
}
