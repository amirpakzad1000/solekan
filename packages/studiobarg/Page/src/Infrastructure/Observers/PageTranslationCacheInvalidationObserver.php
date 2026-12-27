<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Observers;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\PageTranslationModel;
use Studiobarg\Page\Infrastructure\Support\PageCacheKeys;

/**
 * Invalidates page front cache when a translation is saved or deleted.
 * Clears the key for that locale and the page's slug.
 */
class PageTranslationCacheInvalidationObserver
{
    public function saved(PageTranslationModel $translation): void
    {
        $this->invalidateForTranslation($translation);
    }

    public function deleted(PageTranslationModel $translation): void
    {
        $this->invalidateForTranslation($translation);
    }

    private function invalidateForTranslation(PageTranslationModel $translation): void
    {
        $slug = $this->getSlugForPageId((string) $translation->page_id, (string) $translation->locale);
        if ($slug === null || $slug === '') {
            return;
        }
        $key = PageCacheKeys::forLocaleAndSlug($translation->locale, $slug);
        Cache::forget($key);
    }

    private function getSlugForPageId(string $pageId, string $locale): ?string
    {
        $page = EloquentPage::find($pageId);
        return $page?->getSlugForLocale($locale);
    }
}
