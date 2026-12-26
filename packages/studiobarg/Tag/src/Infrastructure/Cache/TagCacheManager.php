<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Cache;

use Closure;
use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;

final class TagCacheManager
{
    private const TAG_TAGS = 'tags';
    private const VERSION_KEY = 'tags:global_version';

    /**
     * Get or set cached value with driver-safe tag/versioning support.
     * Supports both taggable (Redis/Memcached) and non-taggable (file/database) drivers.
     */
    public function remember(string $key, int $ttlSeconds, Closure $callback, array $additionalTags = []): mixed
    {
        if (!config('tag.cache.enabled', true)) {
            return $callback();
        }

        if ($this->supportsTags()) {
            $tags = array_merge([self::TAG_TAGS], $additionalTags);
            return Cache::tags($tags)->remember($key, $ttlSeconds, $callback);
        }

        // Tag emulation for File / Database drivers: prepend global version
        $version = $this->getGlobalVersion();
        $versionedKey = "v{$version}:{$key}";

        return Cache::remember($versionedKey, $ttlSeconds, $callback);
    }

    /**
     * Invalidate a single tag and all related list/selection caches across supported locales.
     *
     * @param array<int, string> $slugs
     */
    public function invalidateTag(string $tagId, array $slugs = []): void
    {
        if (!config('tag.cache.enabled', true)) {
            return;
        }

        $id = (string) $tagId;
        $supportedLocales = array_values(array_unique(array_filter(array_map(
            'strval',
            array_merge(
                (array) config('tag.locales', ['fa', 'en']),
                (array) config('locale.supported', [])
            )
        ))));

        if ($this->supportsTags()) {
            Cache::tags([self::TAG_TAGS, "tag:{$id}"])->flush();
        }

        $version = $this->getGlobalVersion();

        // Clear non-versioned fallback keys
        Cache::forget("tag.{$id}");
        Cache::forget("v{$version}:tag.{$id}");
        Cache::forget("tag.select.bilingual");
        Cache::forget("v{$version}:tag.select.bilingual");

        foreach ($supportedLocales as $loc) {
            $locStr = (string) $loc;
            Cache::forget("tag.{$locStr}.{$id}");
            Cache::forget("tag.select.{$locStr}");
            Cache::forget("v{$version}:tag.{$locStr}.{$id}");
            Cache::forget("v{$version}:tag.select.{$locStr}");

            foreach ($slugs as $slug) {
                if (!empty($slug)) {
                    $slugStr = (string) $slug;
                    Cache::forget("tag.slug.{$slugStr}");
                    Cache::forget("tag.slug.{$locStr}.{$slugStr}");
                    Cache::forget("v{$version}:tag.slug.{$slugStr}");
                    Cache::forget("v{$version}:tag.slug.{$locStr}.{$slugStr}");
                    Cache::forget("v{$version}:tag.slug.{$locStr}." . md5($slugStr));
                }
            }
        }

        $this->invalidateLists();
    }

    /**
     * Invalidate all tag lists and dropdown caches.
     */
    public function invalidateLists(): void
    {
        if (!config('tag.cache.enabled', true)) {
            return;
        }
        if ($this->supportsTags()) {
            Cache::tags([self::TAG_TAGS, 'http_pages'])->flush();
        } else {
            try {
                Cache::increment(self::VERSION_KEY);
            } catch (\Throwable) {
                Cache::forever(self::VERSION_KEY, $this->getGlobalVersion() + 1);
            }
        }
    }

    /**
     * Check if the current cache store supports tagging.
     */
    public function supportsTags(): bool
    {
        try {
            return Cache::getStore() instanceof TaggableStore;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Get the global version integer for tag cache emulation.
     */
    public function getGlobalVersion(): int
    {
        try {
            return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
        } catch (\Throwable) {
            return 1;
        }
    }
}
