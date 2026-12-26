<?php


namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleTranslationCreatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string             $articleId,
        public readonly string             $locale,
        public readonly string             $title,
        public readonly ?string            $slug,
        public readonly ?string            $bodyHtml,
        public readonly ?string            $shortDescription,
        public readonly ?int               $readingTime,
        public readonly ?string            $seoTitle,
        public readonly ?string            $seoDescription,
        public readonly ?DateTimeImmutable $createdAt = null,
        ?string                            $eventId = null,
        ?DateTimeImmutable                 $occurredAt = null,
        ?array                             $metadata = null,
    )
    {
        parent::__construct(
            payload: [
                'articleId'        => $articleId,
                'locale'           => $locale,
                'title'            => $title,
                'slug'             => $slug,
                'bodyHtml'         => $bodyHtml,
                'shortDescription' => $shortDescription,
                'readingTime'      => $readingTime,
                'seoTitle'         => $seoTitle,
                'seoDescription'   => $seoDescription,
                'createdAt'        => $createdAt?->format(DATE_ATOM),
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata
        );
    }

    public static function eventName(): string
    {
        return 'article.translation.created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            articleId: $payload['articleId'],
            locale: $payload['locale'],
            title: $payload['title'],
            slug: $payload['slug'] ?? null,
            bodyHtml: $payload['bodyHtml'] ?? null,
            shortDescription: $payload['shortDescription'] ?? null,
            readingTime: $payload['readingTime'] ?? null,
            seoTitle: $payload['seoTitle'] ?? null,
            seoDescription: $payload['seoDescription'] ?? null,
            createdAt: isset($payload['createdAt']) ? new DateTimeImmutable($payload['createdAt']) : null,
        );
    }
}

