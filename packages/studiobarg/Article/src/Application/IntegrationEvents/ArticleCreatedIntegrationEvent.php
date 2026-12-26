<?php

namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleCreatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string             $articleId,
        public readonly string             $authorId,
        public readonly string             $categoryId,
        public readonly array              $translations = [],
        public readonly ?string            $createdAt = null,
        ?string                            $eventId = null,
        ?DateTimeImmutable                 $occurredAt = null,
        ?array                             $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'articleId'    => $articleId,
                'authorId'     => $authorId,
                'categoryId'   => $categoryId,
                'translations' => $translations,
                'createdAt'    => $createdAt,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata
        );
    }

    public static function eventName(): string
    {
        return 'article.created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            articleId:    $payload['articleId'],
            authorId:     $payload['authorId'],
            categoryId:   $payload['categoryId'],
            translations: $payload['translations'] ?? [],
            createdAt:    $payload['createdAt'] ?? null,
        );
    }
}

