<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SeoCacheNamespace
{
    private static function versionKey(): string
    {
        return config('seo.cache.prefix', 'seo') . '.namespace.v2';
    }

    public static function enabled(): bool
    {
        return (bool) config('seo.cache.enabled', true) && DB::transactionLevel() === 0;
    }

    public static function key(string $key): string
    {
        $version = Cache::rememberForever(self::versionKey(), fn () => Str::uuid()->toString());
        return self::versionKey() . '.' . $version . '.' . hash('sha256', $key);
    }

    public static function invalidate(): void
    {
        if (!config('seo.cache.enabled', true)) { return; }
        $rotate = static fn () => Cache::forever(self::versionKey(), Str::uuid()->toString());
        $rotate();
        if (DB::transactionLevel() > 0) { DB::afterCommit($rotate); }
    }
}
