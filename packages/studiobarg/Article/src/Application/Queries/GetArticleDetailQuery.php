<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Queries;

final class GetArticleDetailQuery
{
    public function __construct(
        public readonly int|string $identifier,
        public readonly bool $bySlug = false,
        public readonly bool $publishedOnly = true
    ) {
    }

    public static function byId(string $id): self
    {
        return new self(identifier: $id, bySlug: false, publishedOnly: false);
    }

    public static function bySlug(string $slug, bool $publishedOnly = true): self
    {
        return new self(identifier: $slug, bySlug: true, publishedOnly: $publishedOnly);
    }
}

