<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class SeoAlertCreatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $alertId,
        public readonly string $type,
        public readonly string $severity,
        public readonly string $message,
        public readonly array $metadata = [],
        public readonly ?string $seoableType = null,
        public readonly ?string $seoableId = null,
        public readonly ?string $detectedAt = null,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $eventMetadata = null
    ) {
        parent::__construct(
            payload: [
                'alertId' => $alertId,
                'type' => $type,
                'severity' => $severity,
                'message' => $message,
                'metadata' => $metadata,
                'seoableType' => $seoableType,
                'seoableId' => $seoableId,
                'detectedAt' => $detectedAt,
            ],
            version: self::eventVersion(),
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $eventMetadata
        );
    }

    public static function eventName(): string
    {
        return 'seo.alert.created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            alertId: $payload['alertId'],
            type: $payload['type'],
            severity: $payload['severity'],
            message: $payload['message'],
            metadata: $payload['metadata'] ?? [],
            seoableType: $payload['seoableType'] ?? null,
            seoableId: $payload['seoableId'] ?? null,
            detectedAt: $payload['detectedAt'] ?? null
        );
    }
}

