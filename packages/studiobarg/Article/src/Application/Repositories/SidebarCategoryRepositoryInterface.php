<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Repositories;

/**
 * Read-only contract for fetching sidebar category data.
 *
 * Lives in the Article module's Application layer because the Article
 * module is the sole consumer. The Category module provides the
 * concrete implementation; the Null Object covers the absent-module case.
 */
interface SidebarCategoryRepositoryInterface
{
    /**
     * Return a flat list of active Blog-context categories with translated
     * name and slug for the given locale, ordered by name, capped at $limit.
     *
     * @return list<array{id: string, title: string, slug: string|null}>
     */
    public function findForSidebar(string $locale, int $limit = 10): array;
}
