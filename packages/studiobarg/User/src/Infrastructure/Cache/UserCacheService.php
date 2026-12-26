<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Cache;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

/**
 * Driver-safe Cache Service for User data.
 * Avoids unguarded Cache::tags() calls that fail on file/database drivers.
 */
final class UserCacheService
{
    private const TTL = 3600;
    private const KEY_PREFIX = 'studiobarg_user:';
    private const TRACKED_KEYS_INDEX = 'studiobarg_user:__tracked_keys';

    public function __construct(
        private readonly ?CacheRepository $cache = null
    ) {
    }

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $namespacedKey = $this->prefixKey($key);
        $this->trackKey($namespacedKey);

        return $this->store()->remember($namespacedKey, $ttl ?? self::TTL, $callback);
    }

    public function forget(string $key): void
    {
        $this->store()->forget($this->prefixKey($key));
    }

    public function flush(): void
    {
        $store = $this->store();
        $tracked = $store->get(self::TRACKED_KEYS_INDEX, []);
        if (is_array($tracked)) {
            foreach ($tracked as $key) {
                if (is_string($key)) {
                    $store->forget($key);
                }
            }
        }
        $store->forget(self::TRACKED_KEYS_INDEX);
    }

    public function getUserByIdKey(string $userId): string
    {
        return "user:id:{$userId}";
    }

    public function getUserByEmailKey(string $email): string
    {
        return 'user:email:' . md5(strtolower(trim($email)));
    }

    public function getUserByMobileKey(string $mobile): string
    {
        return "user:mobile:{$mobile}";
    }

    private function prefixKey(string $key): string
    {
        return self::KEY_PREFIX . $key;
    }

    private function trackKey(string $namespacedKey): void
    {
        $store = $this->store();
        $tracked = $store->get(self::TRACKED_KEYS_INDEX, []);
        if (!is_array($tracked)) {
            $tracked = [];
        }
        if (!in_array($namespacedKey, $tracked, true)) {
            $tracked[] = $namespacedKey;
            $store->put(self::TRACKED_KEYS_INDEX, $tracked, self::TTL);
        }
    }

    private function store(): CacheRepository
    {
        return $this->cache ?? Cache::store();
    }
}
