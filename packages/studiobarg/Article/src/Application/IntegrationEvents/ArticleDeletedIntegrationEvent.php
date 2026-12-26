<?php


namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleDeletedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string  $articleId,
        public readonly ?string $authorId,
        public readonly bool    $isForceDelete = false,
        ?string                 $eventId = null,
        ?DateTimeImmutable      $occurredAt = null,
        ?array                  $metadata = null,
    )
    {
        parent::__construct(
            payload: [
                'articleId' => $articleId,
                'authorId' => $authorId,
                'isForceDelete' => $isForceDelete,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'article.deleted';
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
            isForceDelete: $payload['isForceDelete'] ?? false,
        );
    }
}
