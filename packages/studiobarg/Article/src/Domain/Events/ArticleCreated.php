<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Events;

/**
 * Domain event raised when an article is created.
 *
 * Carries only primitives — safely serializable by Laravel's queue system.
 *
 * SRP  : one event, one reason to change.
 * DIP  : no dependency on infrastructure or application layer.
 */
final class ArticleCreated
{
    public function __construct(
        public readonly string             $articleId,
        public readonly string             $title,
        public readonly string             $locale,
        public readonly \DateTimeInterface $createdAt,
        public readonly ?string            $authorId = null,
        public readonly ?string            $slug = null,
        public readonly ?array             $seoData = null,
    ) {}
}
