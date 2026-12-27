<?php

declare(strict_types=1);

namespace Studiobarg\Page\Domain\Repositories;

use Studiobarg\Page\Domain\Entities\Page;
use Studiobarg\Page\Domain\ValueObjects\PageSlug;

interface PageRepositoryInterface
{
    public function findById(string $id): ?Page;

    public function findBySlug(PageSlug $slug): ?Page;

    public function findAll(): array;

    public function paginate(int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    public function save(Page $page): Page;

    public function delete(Page $page): bool;

    public function existsBySlug(PageSlug $slug, ?string $excludeId = null): bool;

    /**
     * Find page by canonical slug, returning content from translation when present for the given locale.
     * Falls back to pages.title and pages.content when no translation exists (backward compatible).
     */
    public function findBySlugAndLocale(PageSlug $slug, string $locale): ?Page;

    /**
     * Check whether a translation row exists for the given page and locale.
     */
    public function hasTranslation(string $pageId, string $locale): bool;
}

