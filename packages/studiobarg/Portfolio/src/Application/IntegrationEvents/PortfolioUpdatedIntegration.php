<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class PortfolioUpdatedIntegration extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly array $translations = [],
        public readonly array $oldTranslations = [],
        public readonly ?string $status = null,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'portfolioId'     => $this->portfolioId,
                'translations'    => $this->translations,
                'oldTranslations' => $this->oldTranslations,
                'status'          => $this->status,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'portfolio.updated.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'portfolio_id'     => $this->portfolioId,
            'portfolioId'      => $this->portfolioId,
            'translations'     => $this->translations,
            'old_translations' => $this->oldTranslations,
            'oldTranslations'  => $this->oldTranslations,
            'status'           => $this->status,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            portfolioId:     $payload['portfolioId'] ?? $payload['portfolio_id'],
            translations:    $payload['translations'] ?? [],
            oldTranslations: $payload['oldTranslations'] ?? $payload['old_translations'] ?? [],
            status:          $payload['status'] ?? null,
            eventId:         $payload['event_id'] ?? null,
        );
    }
}

