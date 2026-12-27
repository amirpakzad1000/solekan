<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class PortfolioDeletedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly string $slug,
        public readonly bool $forceDelete = false,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'portfolioId' => $this->portfolioId,
                'slug' => $this->slug,
                'forceDelete' => $this->forceDelete,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'portfolio.deleted';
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
            forceDelete: $payload['forceDelete'] ?? false,
        );
    }
}
