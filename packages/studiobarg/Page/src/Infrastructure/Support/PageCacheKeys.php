<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Support;

/**
 * Stable cache keys for page front view model.
 * Used by GetPageForFrontBySlugService and invalidation observers.
 */
final class PageCacheKeys
{
    private const PREFIX = 'page.front:';

    public static function forLocaleAndSlug(string $locale, string $slug): string
    {
        return self::PREFIX . $locale . ':' . $slug;
    }

    /**
     * All cache keys for a given slug (all supported locales).
     * Used when a page is saved or deleted.
     *
     * @return list<string>
     */
    public static function allForSlug(string $slug): array
    {
        $locales = config('locale.supported', ['fa', 'en']);
        $keys = [];
        foreach ($locales as $locale) {
            $keys[] = self::forLocaleAndSlug($locale, $slug);
        }
        return $keys;
    }
}
