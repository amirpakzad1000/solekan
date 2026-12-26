<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\IntegrationEvents;

use Eventing\Support\BaseDomainEvent;

final class TagDeletedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $tagId,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string { return 'tag.deleted.integration'; }
    public static function eventVersion(): int { return 1; }

    public function toPayload(): array { return ['tag_id' => $this->tagId]; }

    public static function fromPayload(array $payload): static
    {
        return new static(tagId: $payload['tag_id']);
    }
}