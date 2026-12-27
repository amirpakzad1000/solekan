<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Cache;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;

/**
 * Driver-safe cache manager (compatible with file, database, array, and redis).
 * Never calls Cache::tags() directly.
 */
final class TeamCacheService implements TeamCacheManagerInterface
{
    private const KEY_REGISTRY = 'team:cache_registry';

    public function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        if (! (bool) config('team.cache.enabled', true)) {
            return $callback();
        }

        $prefixedKey = $this->prefixKey($key);
        $this->trackKey($prefixedKey);

        return Cache::remember($prefixedKey, max(1, $ttlSeconds), $callback);
    }

    public function forget(string $key): void
    {
        Cache::forget($this->prefixKey($key));
    }

    public function flushTeamCache(): void
    {
        $registryKey = $this->prefixKey(self::KEY_REGISTRY);
        $keys = Cache::get($registryKey, []);
        if (is_array($keys)) {
            foreach ($keys as $cacheKey) {
                if (is_string($cacheKey) && $cacheKey !== '') {
                    Cache::forget($cacheKey);
                }
            }
        }
        Cache::forget($registryKey);

        foreach ((array) config('team.locales', ['fa', 'en']) as $locale) {
            foreach ([4, 8, 12] as $limit) {
                Cache::forget($this->prefixKey("team:list:{$locale}:featured:{$limit}"));
                Cache::forget($this->prefixKey("team:list:{$locale}:active:{$limit}"));
                Cache::forget($this->prefixKey("team:home:{$locale}:{$limit}"));
            }
            Cache::forget($this->prefixKey("team:list:{$locale}:active:all"));
            Cache::forget($this->prefixKey("team:list:{$locale}:featured:all"));
        }
    }

    private function prefixKey(string $key): string
    {
        $prefix = (string) config('team.cache.prefix', 'team');

        return str_starts_with($key, $prefix . ':') ? $key : $prefix . ':' . $key;
    }

    private function trackKey(string $prefixedKey): void
    {
        $registryKey = $this->prefixKey(self::KEY_REGISTRY);
        $keys = Cache::get($registryKey, []);
        if (! is_array($keys)) {
            $keys = [];
        }

        if (! in_array($prefixedKey, $keys, true)) {
            $keys[] = $prefixedKey;
            Cache::forever($registryKey, $keys);
        }
    }
}
