<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Cache;

use Closure;
use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;

final class ArticleCacheManager
{
    private const TAG_ARTICLES = 'articles';
    private const VERSION_KEY = 'articles:global_version';

    /**
     * Get or set cached value with driver-safe tag/versioning support.
     */
    public function remember(string $key, int $ttlSeconds, Closure $callback, array $additionalTags = []): mixed
    {
        if (!config('article.cache.enabled', true)) {
            return $callback();
        }

        if ($this->supportsTags()) {
            $tags = array_merge([self::TAG_ARTICLES], $additionalTags);
            return Cache::tags($tags)->remember($key, $ttlSeconds, $callback);
        }

        // Tag emulation for File / Database drivers: prepend global version
        $version = $this->getGlobalVersion();
        $versionedKey = "v{$version}:{$key}";

        return Cache::remember($versionedKey, $ttlSeconds, $callback);
    }

    /**
     * Invalidate a single article by ID and its slugs across all supported locales.
     */
    public function invalidateArticle(string|int $articleId, array $slugs = []): void
    {
        $id = (string) $articleId;
        $supportedLocales = (array) config('locale.supported', ['fa', 'en']);

        if ($this->supportsTags()) {
            Cache::tags(["article:{$id}"])->flush();
            $this->invalidateLists();
            return;
        }

        $version = $this->getGlobalVersion();

        // Clear non-versioned fallback keys
        Cache::forget("article.{$id}");
        Cache::forget("article.detail.{$id}");

        // Clear versioned keys
        Cache::forget("v{$version}:article.{$id}");
        Cache::forget("v{$version}:article.detail.{$id}");

        foreach ($supportedLocales as $loc) {
            // Unify detail, model, and locale-specific keys
            Cache::forget("article.{$loc}.{$id}");
            Cache::forget("article.detail.{$id}.{$loc}");
            Cache::forget("article.detail.{$loc}.{$id}");

            Cache::forget("v{$version}:article.{$loc}.{$id}");
            Cache::forget("v{$version}:article.detail.{$id}.{$loc}");
            Cache::forget("v{$version}:article.detail.{$loc}.{$id}");
            Cache::forget("v{$version}:article.model.{$id}.{$loc}");

            foreach ($slugs as $slug) {
                if (!empty($slug)) {
                    $slugStr = (string) $slug;
                    Cache::forget("article.slug.{$slugStr}");
                    Cache::forget("article.slug.{$loc}.{$slugStr}");

                    Cache::forget("v{$version}:article.slug.{$slugStr}");
                    Cache::forget("v{$version}:article.slug.{$loc}.{$slugStr}");
                    Cache::forget("v{$version}:article.slug.{$loc}." . md5($slugStr));
                }
            }
        }

        $this->invalidateLists();
    }

    /**
     * Invalidate all article listings and aggregate buckets.
     */
    public function invalidateLists(): void
    {
        if ($this->supportsTags()) {
            Cache::tags([self::TAG_ARTICLES, 'http_pages', 'home_latest'])->flush();
        } else {
            Cache::increment(self::VERSION_KEY);
        }
    }

    public function supportsTags(): bool
    {
        return Cache::getStore() instanceof TaggableStore;
    }

    private function getGlobalVersion(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }
}
