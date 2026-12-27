<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class PortfolioStatusChangedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly string $slug,
        public readonly string $previousStatus,
        public readonly string $newStatus,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'portfolioId' => $this->portfolioId,
                'slug' => $this->slug,
                'previousStatus' => $this->previousStatus,
                'newStatus' => $this->newStatus,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'portfolio.status_changed';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            portfolioId: $payload['portfolioId'],
            slug: $payload['slug'],
            previousStatus: $payload['previousStatus'],
            newStatus: $payload['newStatus'],
        );
    }
}
