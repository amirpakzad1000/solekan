<?php

namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleUpdatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string  $articleId,
        public readonly ?string $authorId = null,
        public readonly ?string $categoryId = null,
        public readonly array   $translations = [],
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
        ?array $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'articleId'    => $articleId,
                'authorId'     => $authorId,
                'categoryId'   => $categoryId,
                'translations' => $translations,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'article.updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            articleId: $payload['articleId'],
            authorId: $payload['authorId'] ?? null,
            categoryId: $payload['categoryId'] ?? null,
            translations: $payload['translations'] ?? [],
        );
    }
}
