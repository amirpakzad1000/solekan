<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Contracts;

use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Entities\SlugHistory;

interface SeoRepositoryInterface
{
    public function save(SeoMeta $seoMeta): void;

    public function findById(string $id): ?SeoMeta;

    public function findBySeoable(string $seoableId, string $seoableType, ?string $locale = null): ?SeoMeta;

    public function findBySlugAndContext(string $slug, string $context): ?SeoMeta;

    public function delete(string $id): void;

    public function saveSlugHistory(SlugHistory $slugHistory): void;

    public function findSlugHistoryByOldSlug(string $oldSlug, string $context): ?SlugHistory;

    /**
     * @return array<SeoMeta>
     */
    public function findAllForSitemap(string $context, bool $activeOnly = true): array;

    /**
     * Find all SEO meta for sitemap filtered by locale translation existence.
     * For EN locale, only returns entities that have EN translations.
     * For FA locale, returns all published entities (existing rules).
     *
     * @param string $context The SEO context
     * @param string $locale The locale ('fa' or 'en')
     * @param bool $activeOnly Whether to filter by active status
     * @return array<SeoMeta>
     */
    public function findAllForSitemapByLocale(string $context, string $locale, bool $activeOnly = true): array;
}

