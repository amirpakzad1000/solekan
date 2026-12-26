<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Repositories;

/**
 * Null Object — used when the Category module is not installed.
 * Returns an empty list so the sidebar renders without a categories block.
 */
final class NullSidebarCategoryRepository implements SidebarCategoryRepositoryInterface
{
    public function findForSidebar(string $locale, int $limit = 10): array
    {
        return [];
    }
}
