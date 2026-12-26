<?php

declare(strict_types=1);

namespace Eventing\Envelop;

use Eventing\Contracts\DomainEvent;

final class EventEnvelope
{
    public function __construct(
        public readonly string $eventId,
        public readonly string $eventName,
        public readonly int $version,
        public readonly \DateTimeImmutable $occurredAt,
        public readonly DomainEvent $event,
        public readonly ?string $correlationId = null,
        public readonly ?string $causationId = null,
        public readonly ?string $tenantId = null,
        public readonly array $metadata = []
    ) {}

    public static function createFor(DomainEvent $event): self
    {
        return new self(
            eventId:    $event->eventId(),
            eventName:  $event::eventName(),
            version:    $event::eventVersion(),
            occurredAt: $event->occurredAt(),
            event:      $event
        );
    }

    public static function wrapExisting(
        string $eventId,
        string $eventName,
        int $version,
        DomainEvent $event,
        \DateTimeImmutable $occurredAt,
        ?string $correlationId = null,
        ?string $causationId = null,
        ?string $tenantId = null,
        array $metadata = []
    ): self {
        return new self(
            eventId: $eventId,
            eventName: $eventName,
            version: $version,
            occurredAt: $occurredAt,
            event: $event,
            correlationId: $correlationId,
            causationId: $causationId,
            tenantId: $tenantId,
            metadata: $metadata
        );
    }

    public function toArray(): array
    {
        return [
            'event_id'       => $this->eventId,
            'event_name'     => $this->eventName,
            'event_version'  => $this->version,
            'occurred_at'    => $this->occurredAt->format(DATE_ATOM),
            'payload'        => $this->event->toPayload(),
            'correlation_id' => $this->correlationId,
            'causation_id'   => $this->causationId,
            'tenant_id'      => $this->tenantId,
            'metadata'       => $this->metadata,
        ];
    }
}
