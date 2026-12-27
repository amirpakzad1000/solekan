<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\IntegrationEvents;

use Eventing\Support\BaseDomainEvent;

final class PageCreatedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $pageId,
        public readonly array $translations,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'page.created.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'page_id' => $this->pageId,
            'translations' => $this->translations,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            pageId: $payload['page_id'],
            translations: $payload['translations'] ?? [],
        );
    }
}

