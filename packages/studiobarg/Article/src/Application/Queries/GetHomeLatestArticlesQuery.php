<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Queries;

/**
 * Query for latest published articles to display on the home page blog section.
 */
final class GetHomeLatestArticlesQuery
{
    public function __construct(
        public readonly int $limit = 3
    ) {
    }

    public static function default(): self
    {
        return new self(limit: 3);
    }

    public static function withLimit(int $limit): self
    {
        return new self(limit: max(1, min(20, $limit)));
    }
}
