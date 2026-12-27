<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class PortfolioUpdatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly string $slug = '',
        public readonly string $status = 'active',
        public readonly array $translations = [],
        public readonly array $oldTranslations = [],
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'portfolioId'     => $this->portfolioId,
                'slug'            => $this->slug,
                'status'          => $this->status,
                'translations'    => $this->translations,
                'oldTranslations' => $this->oldTranslations,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'portfolio.updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            portfolioId:     $payload['portfolioId'],
            slug:            $payload['slug'],
            status:          $payload['status'],
            translations:    $payload['translations'] ?? [],
            oldTranslations: $payload['oldTranslations'] ?? [],
        );
    }
}
