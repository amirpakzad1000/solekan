<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Cache;

use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Studiobarg\Category\Domain\ValueObjects\Context;

/**
 * Driver-safe caching wrapper for category queries.
 *
 * Supports tag-capable stores (Redis, Memcached) and plain stores
 * (file, database, array) using a generation counter/UUID key.
 */
final class CategoryCacheService
{
    private function prefix(): string
    {
        return (string) config('category.cache.prefix', 'category');
    }

    private function generationKey(): string
    {
        return $this->prefix() . '.cache.generation';
    }

    private function ttl(): int
    {
        return (int) config('category.cache.ttl', 3600);
    }

    private function enabled(): bool
    {
        return (bool) config('category.cache.enabled', true);
    }

    private function supportsTags(): bool
    {
        return Cache::getStore() instanceof TaggableStore;
    }

    /**
     * @return list<string>
     */
    private function tags(?Context $context, ?string $locale): array
    {
        $prefix = $this->prefix();
        $tags = [$prefix];

        if ($context !== null) {
            $tags[] = "{$prefix}.context.{$context->getValue()}";
        }

        if ($locale !== null) {
            $tags[] = "{$prefix}.locale.{$locale}";
        }

        return $tags;
    }

    /**
     * @param list<string> $tags
     */
    private function remember(string $key, array $tags, callable $callback): mixed
    {
        $prefixedKey = $this->prefix() . '.' . $key;

        if ($this->supportsTags()) {
            return Cache::tags($tags)->remember($prefixedKey, $this->ttl(), $callback);
        }

        $generation = (string) Cache::get($this->generationKey(), 'initial');

        return Cache::remember("{$prefixedKey}.{$generation}", $this->ttl(), $callback);
    }

    public function rememberAll(Context $context, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        return $this->remember(
            "all.{$context->getValue()}.{$locale}",
            $this->tags($context, $locale),
            $callback,
        );
    }

    public function rememberRoots(Context $context, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        return $this->remember(
            "roots.{$context->getValue()}.{$locale}",
            $this->tags($context, $locale),
            $callback,
        );
    }

    public function rememberChildren(string $parentId, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        $prefix = $this->prefix();

        return $this->remember(
            "children.{$parentId}.{$locale}",
            [$prefix, "{$prefix}.parent.{$parentId}", "{$prefix}.locale.{$locale}"],
            $callback,
        );
    }

    public function rememberTree(Context $context, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        return $this->remember(
            "tree.{$context->getValue()}.{$locale}",
            $this->tags($context, $locale),
            $callback,
        );
    }

    public function rememberBreadcrumb(string $categoryId, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        $prefix = $this->prefix();

        return $this->remember(
            "breadcrumb.{$categoryId}.{$locale}",
            [$prefix, "{$prefix}.id.{$categoryId}", "{$prefix}.locale.{$locale}"],
            $callback,
        );
    }

    public function rememberById(string $id, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        $prefix = $this->prefix();

        return $this->remember(
            "id.{$id}.{$locale}",
            [$prefix, "{$prefix}.id.{$id}", "{$prefix}.locale.{$locale}"],
            $callback,
        );
    }

    public function rememberSlug(Context $context, string $slug, string $locale, callable $callback): mixed
    {
        if (!$this->enabled()) {
            return $callback();
        }

        return $this->remember(
            "slug.{$context->getValue()}.{$slug}.{$locale}",
            $this->tags($context, $locale),
            $callback,
        );
    }

    public function flush(?Context $context = null, ?string $locale = null): void
    {
        if (!$this->supportsTags()) {
            Cache::forever($this->generationKey(), (string) Str::uuid());
            return;
        }

        Cache::tags($this->tags($context, $locale))->flush();
    }
}
