<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Services;

interface FrontPortfolioRepositoryInterface
{
    /**
     * Paginate active portfolios for front-end display.
     * Selects: id, title, slug, description, status, client_name, start_date, end_date, created_at
     * Eager loads: services, media
     */
    public function paginateActive(int $page, int $perPage): object;

    /**
     * Find portfolio detail by slug with sections (ordered by order field).
     * Returns null if not found or inactive.
     * Eager loads: sections, services, media
     */
    public function findBySlug(string $slug): ?object;

    /**
     * Get related portfolios based on shared services.
     * Excludes the given portfolio ID from results.
     */
    public function getRelated(string $portfolioId, int $limit): array;

    /**
     * Paginate trashed (soft-deleted) portfolios for admin trash management.
     */
    public function paginateTrashed(int $page, int $perPage): object;

    /**
     * Paginate all portfolios for admin list with optional search and service filter.
     * Selects: id, title, slug, status, client_name, created_at
     * Eager loads: services, media
     */
    public function paginateAll(int $page, int $perPage, ?string $search, ?string $serviceId): object;
}
