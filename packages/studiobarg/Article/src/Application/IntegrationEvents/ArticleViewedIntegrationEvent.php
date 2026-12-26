<?php


namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleViewedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string            $articleId,
        public readonly ?string           $viewerId,
        public readonly DateTimeImmutable $viewedAt,
        ?string                           $eventId = null,
        ?DateTimeImmutable                $occurredAt = null,
        ?array                            $metadata = null,
    )
    {
        parent::__construct(
            payload: [
                'articleId' => $articleId,
                'viewerId' => $viewerId,
                'viewedAt' => $viewedAt->format(DATE_ATOM),
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'article.viewed';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            articleId: $payload['articleId'],
            viewerId: $payload['viewerId'] ?? null,
            viewedAt: new DateTimeImmutable($payload['viewedAt']),
        );
    }
}
