<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleMediaUpdatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string  $articleId,
        public readonly ?string $thumbnail = null,
        public readonly ?string $banner = null,
        public readonly ?array  $gallery = null,
        ?string                 $eventId = null,
        ?DateTimeImmutable      $occurredAt = null,
        ?array                  $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'articleId'  => $articleId,
                'thumbnail'  => $thumbnail,
                'banner'     => $banner,
                'gallery'    => $gallery,
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata
        );
    }

    public static function eventName(): string
    {
        return 'article.media.updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            articleId:  $payload['articleId'],
            thumbnail:  $payload['thumbnail'] ?? null,
            banner:     $payload['banner'] ?? null,
            gallery:    $payload['gallery'] ?? null,
        );
    }
}
