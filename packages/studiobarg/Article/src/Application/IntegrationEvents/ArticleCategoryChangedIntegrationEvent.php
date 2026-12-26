<?php


namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleCategoryChangedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string             $articleId,
        public readonly string             $categoryId,
        public readonly string             $categoryName,
        public readonly string             $categorySlug,
        public readonly ?DateTimeImmutable $changedAt = null,
        ?string                            $eventId = null,
        ?DateTimeImmutable                 $occurredAt = null,
        ?array                             $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'articleId'    => $articleId,
                'categoryId'   => $categoryId,
                'categoryName' => $categoryName,
                'categorySlug' => $categorySlug,
                'changedAt'    => $changedAt?->format(DATE_ATOM),
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'article.category.changed';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            articleId:    $payload['articleId'],
            categoryId:   $payload['categoryId'],
            categoryName: $payload['categoryName'],
            categorySlug: $payload['categorySlug'],
            changedAt: isset($payload['changedAt'])
                ? new DateTimeImmutable($payload['changedAt'])
                : null,
        );
    }
}

