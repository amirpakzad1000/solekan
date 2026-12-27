<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Observers;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Infrastructure\Support\PageCacheKeys;

/**
 * Invalidates page front cache when a page is saved or deleted.
 * Clears keys for all supported locales for that page's slug.
 */
class PageCacheInvalidationObserver
{
    public function saved(EloquentPage $page): void
    {
        $this->invalidateForPage($page);
    }

    public function deleted(EloquentPage $page): void
    {
        $this->invalidateForPage($page);
    }

    private function invalidateForPage(EloquentPage $page): void
    {
        // 1. Invalidate by current slug if available
        $slug = $page->slug;
        if (!empty($slug)) {
            $this->invalidateForSlug($slug);
        }

        // 2. Invalidate for all associated central slugs
        if (method_exists($page, 'slugs')) {
            try {
                $slugValues = $page->slugs()->pluck('slug')->toArray();
                foreach ($slugValues as $s) {
                    if (!empty($s)) {
                        $parts = array_filter(explode('/', $s));
                        $baseSlug = end($parts) ?: $s;
                        $this->invalidateForSlug($baseSlug);
                    }
                }
            } catch (\Throwable $e) {
                // Table might not be ready or relation not resolvable during early migration/seed
            }
        }
    }

    private function invalidateForSlug(?string $slug): void
    {
        if (empty($slug)) {
            return;
        }

        foreach (PageCacheKeys::allForSlug($slug) as $key) {
            Cache::forget($key);
        }
    }
}
