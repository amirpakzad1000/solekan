<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\IntegrationEvents;

use Eventing\Support\BaseDomainEvent;

final class PageDeletedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $pageId,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'page.deleted.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'page_id' => $this->pageId,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            pageId: $payload['page_id'],
        );
    }
}

