<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Queries;

/**
 * Null Object — bound via bindIf() when the Category module is absent.
 * Always returns an empty list so consumers render gracefully.
 */
final class NullContextCategoryQuery implements ContextCategoryQueryInterface
{
    public function getByContext(string $context, string $locale, int $limit = 100): \Illuminate\Support\Collection
    {
        return collect();
    }
}
