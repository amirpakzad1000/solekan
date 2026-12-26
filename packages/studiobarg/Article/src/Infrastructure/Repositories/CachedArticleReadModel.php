<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Article\Domain\Collections\PaginatedResult;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;

final class CachedArticleReadModel implements ArticleReadModelInterface
{
    public function __construct(
        private readonly EloquentArticleReadModel $inner,
        private readonly ArticleCacheManager $cacheManager,
    ) {}

    public function list(ListArticlesQuery $query, string $locale): PaginatedResult
    {
        // کوئری‌هایی که سرچ یا وضعیت سطل زباله دارند را کش نمی‌کنیم
        if ($query->search !== null || $query->trashed) {
            return $this->inner->list($query, $locale);
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        // Include ALL criteria (especially publishedOnly and date bounds) so an admin
        // or archive listing can never populate an unrelated public cache entry.
        $fingerprint = hash('sha256', json_encode(get_object_vars($query), JSON_THROW_ON_ERROR));
        $cacheKey = "articles.list.v2.{$locale}.p{$page}.{$fingerprint}";

        return $this->cacheManager->remember(
            key: $cacheKey,
            ttlSeconds: (int) config('article.cache.ttl', 1800),
            callback: fn () => $this->inner->list($query, $locale)
        );
    }

    public function getPopular(string $locale, int $limit = 5): array
    {
        $cacheKey = "articles.popular.v2.{$locale}.{$limit}";

        return $this->cacheManager->remember(
            key: $cacheKey,
            ttlSeconds: 3600, // ۱ ساعت TTL
            callback: fn () => $this->inner->getPopular($locale, $limit)
        );
    }

    public function getLatest(string $locale, int $limit = 5): array
    {
        $cacheKey = "articles.latest.v2.{$locale}.{$limit}";

        return $this->cacheManager->remember(
            key: $cacheKey,
            ttlSeconds: 1800, // ۳۰ دقیقه TTL
            callback: fn () => $this->inner->getLatest($locale, $limit)
        );
    }

    public function getAdjacent(string $locale, string $articleId, string $publishedAt): array
    {
        // Cheap indexed lookups; avoid keeping stale adjacent links after unpublish.
        return $this->inner->getAdjacent($locale, $articleId, $publishedAt);
    }
}
