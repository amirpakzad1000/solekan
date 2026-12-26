<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Entities\SlugHistory;

final class CachedSeoRepository implements SeoRepositoryInterface
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository
    ) {
    }

    private function cacheEnabled(): bool
    {
        return SeoCacheNamespace::enabled();
    }

    private function cacheTtl(): int
    {
        return config('seo.cache.ttl', 3600);
    }

    private function cacheKey(string $key): string
    {
        return SeoCacheNamespace::key($key);
    }

    public function save(SeoMeta $seoMeta): void
    {
        $this->repository->save($seoMeta);
        SeoCacheNamespace::invalidate();
    }

    public function findById(string $id): ?SeoMeta
    {
        if (!$this->cacheEnabled()) {
            return $this->repository->findById($id);
        }

        return Cache::remember(
            $this->cacheKey("id.{$id}"),
            $this->cacheTtl(),
            fn() => $this->repository->findById($id)
        );
    }

    public function findBySeoable(string $seoableId, string $seoableType, ?string $locale = null): ?SeoMeta
    {
        if (!$this->cacheEnabled()) {
            return $this->repository->findBySeoable($seoableId, $seoableType, $locale);
        }

        $locKey = $locale ? ".{$locale}" : '';
        $key = $this->cacheKey("seoable.{$seoableType}.{$seoableId}{$locKey}");

        return Cache::remember(
            $key,
            $this->cacheTtl(),
            fn() => $this->repository->findBySeoable($seoableId, $seoableType, $locale)
        );
    }

    public function findBySlugAndContext(string $slug, string $context): ?SeoMeta
    {
        if (!$this->cacheEnabled()) {
            return $this->repository->findBySlugAndContext($slug, $context);
        }

        $key = $this->cacheKey("slug.{$context}.{$slug}." . app()->getLocale());

        return Cache::remember(
            $key,
            $this->cacheTtl(),
            fn() => $this->repository->findBySlugAndContext($slug, $context)
        );
    }

    public function delete(string $id): void
    {
        // Get the entity before deletion to invalidate cache properly
        $seoMeta = $this->repository->findById($id);

        $this->repository->delete($id);

        if ($seoMeta !== null) {
            SeoCacheNamespace::invalidate();
        }
    }

    public function saveSlugHistory(SlugHistory $slugHistory): void
    {
        $this->repository->saveSlugHistory($slugHistory);
    }

    public function findSlugHistoryByOldSlug(string $oldSlug, string $context): ?SlugHistory
    {
        // Don't cache slug history lookups as they're less frequent
        return $this->repository->findSlugHistoryByOldSlug($oldSlug, $context);
    }

    public function findAllForSitemap(string $context, bool $activeOnly = true): array
    {
        return $this->repository->findAllForSitemap($context, $activeOnly);
    }

    public function findAllForSitemapByLocale(string $context, string $locale, bool $activeOnly = true): array
    {
        return $this->repository->findAllForSitemapByLocale($context, $locale, $activeOnly);
    }
}
