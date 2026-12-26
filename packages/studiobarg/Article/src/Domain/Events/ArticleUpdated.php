<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Events;

/**
 * Domain event raised when an article is updated.
 *
 * Carries only primitives so the event is safely serializable
 * by Laravel's queue system without hydrating domain objects.
 *
 * SRP  : one event, one reason to change (article update happened).
 * DIP  : no dependency on infrastructure or application layer.
 */
final class ArticleUpdated
{
    public function __construct(
        public readonly string             $articleId,
        public readonly string             $title,
        public readonly string             $locale,
        public readonly \DateTimeInterface $updatedAt,
        public readonly bool               $titleChanged = false,
        public readonly array              $changedFields = [],
        public readonly ?string            $slug = null,
    ) {}
}
