<?php


namespace Studiobarg\Article\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ArticleTranslationUpdatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string $articleId,
        public readonly string $locale,
        public readonly string $title,
        public readonly string $slug,
        public readonly string $bodyHtml,
        public readonly string $shortDescription,
        public readonly int $readingTime,
        DateTimeImmutable $occurredAt = new DateTimeImmutable()
    ) {
        parent::__construct($occurredAt);
    }

    public static function eventName(): string { return 'article.translation.updated'; }
    public static function eventVersion(): int { return 1; }

    public function toPayload(): array
    {
        return [
            'articleId'        => $this->articleId,
            'locale'           => $this->locale,
            'title'            => $this->title,
            'slug'             => $this->slug,
            'bodyHtml'         => $this->bodyHtml,
            'shortDescription' => $this->shortDescription,
            'readingTime'      => $this->readingTime,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(...$payload);
    }
}

