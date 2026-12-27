<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class PortfolioMediaUpdatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly string $collectionName,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'portfolioId' => $this->portfolioId,
                'collectionName' => $this->collectionName,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'portfolio.media.updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            portfolioId: $payload['portfolioId'],
            collectionName: $payload['collectionName'],
        );
    }
}
