<?php

declare(strict_types=1);

namespace Eventing\Serialization;

use Eventing\Envelop\EventEnvelope;

final class EventSerializer
{
    public function __construct(
        private readonly EventTypeRegistry $registry,
    ) {}

    public function serialize(EventEnvelope $envelope): string
    {
        return json_encode($envelope->toArray(), JSON_THROW_ON_ERROR);
    }

    public function deserialize(string $json): EventEnvelope
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $eventName    = $data['event_name']    ?? '';
        $eventVersion = (int) ($data['event_version'] ?? 1);

        // Try exact version first, then fall back to the latest registered version.
        $eventClass = $this->registry->getEventClass($eventName, $eventVersion)
            ?? $this->registry->getLatestEventClass($eventName);

        if ($eventClass === null) {
            throw new \RuntimeException(
                "No event class registered for [{$eventName}] (v{$eventVersion})."
            );
        }

        $event = $eventClass::fromPayload($data['payload'] ?? []);

        return EventEnvelope::wrapExisting(
            eventId:       $data['event_id'],
            eventName:     $eventName,
            version:       $eventVersion,
            event:         $event,
            occurredAt:    new \DateTimeImmutable($data['occurred_at']),
            correlationId: $data['correlation_id'] ?? null,
            causationId:   $data['causation_id']   ?? null,
            tenantId:      $data['tenant_id']       ?? null,
            metadata:      $data['metadata']        ?? [],
        );
    }
}
