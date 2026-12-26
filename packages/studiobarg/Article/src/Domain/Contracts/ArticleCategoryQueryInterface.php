<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

interface ArticleCategoryQueryInterface
{
    public function findByIdOrSlug(string $slugOrId, ?string $locale = null): ?object;

    /**
     * @return iterable<object>
     */
    public function getCategoriesWithArticleCount(?string $locale = null): iterable;

    /**
     * @return array<string|int, string>
     */
    public function getCategoriesForSelect(): array;
}
