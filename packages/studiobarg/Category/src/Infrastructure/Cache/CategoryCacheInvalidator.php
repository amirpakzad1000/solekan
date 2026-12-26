<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Cache;

use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class CategoryCacheInvalidator
{
    public function __construct(
        private readonly CategoryCacheService $cache,
    ) {}

    private function prefix(): string
    {
        return (string) config('category.cache.prefix', 'category');
    }

    private function supportsTags(): bool
    {
        return Cache::getStore() instanceof TaggableStore;
    }

    /**
     * @param list<string> $tags
     */
    private function flush(array $tags): void
    {
        if (!config('category.cache.enabled', true)) {
            return;
        }
        if (!$this->supportsTags()) {
            $this->cache->flush();
            return;
        }

        Cache::tags($tags)->flush();
    }

    public function invalidateCategory(string $categoryId): void
    {
        $prefix = $this->prefix();
        $this->flush(["{$prefix}.id.{$categoryId}"]);
    }

    public function invalidateParent(string $parentId): void
    {
        $prefix = $this->prefix();
        $this->flush(["{$prefix}.parent.{$parentId}"]);
    }

    public function invalidateContext(Context $context): void
    {
        $prefix = $this->prefix();
        $this->flush(["{$prefix}.context.{$context->getValue()}"]);
    }

    public function invalidateLocale(string $locale): void
    {
        $prefix = $this->prefix();
        $this->flush(["{$prefix}.locale.{$locale}"]);
    }

    public function invalidateContextLocale(Context $context, string $locale): void
    {
        $prefix = $this->prefix();
        $this->flush([
            "{$prefix}.context.{$context->getValue()}",
            "{$prefix}.locale.{$locale}",
        ]);
    }

    public function invalidateAll(): void
    {
        $this->flush([$this->prefix()]);
    }
}
