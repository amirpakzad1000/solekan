<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Queries;

final class GetRelatedPropertiesForArticleQuery
{
    public function __construct(
        public readonly string $articleId,
        public readonly int $limit = 8,
        public readonly ?string $locale = null,
    ) {
    }
}
