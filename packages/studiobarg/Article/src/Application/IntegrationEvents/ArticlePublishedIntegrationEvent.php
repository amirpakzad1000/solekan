<?php


namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticlePublishedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string            $articleId,
        public readonly ?string           $authorId,
        public readonly DateTimeImmutable $publishedAt,
        ?string                           $eventId = null,
        ?DateTimeImmutable                $occurredAt = null,
        ?array                            $metadata = null,
    )
    {
        parent::__construct(
            payload: [
                'articleId' => $articleId,
                'authorId' => $authorId,
                'publishedAt' => $publishedAt->format(DATE_ATOM),
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'article.published';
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
            publishedAt: new DateTimeImmutable($payload['publishedAt']),
        );
    }
}
