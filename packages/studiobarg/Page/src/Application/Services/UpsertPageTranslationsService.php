<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Services;

use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\PageTranslationModel;
use Studiobarg\Slug\Infrastructure\Models\SlugModel;
use Studiobarg\Page\Domain\ValueObjects\PageSlug;
use Studiobarg\Page\Infrastructure\Support\BodyHtmlSanitizer;
use Studiobarg\Page\Infrastructure\Support\PageCacheKeys;
use Illuminate\Support\Facades\Cache;

/**
 * Application service: upsert page_translations for a page by locale.
 * Enforces locale in config('locale.supported'). Routing and slug uniqueness are handled centrally.
 */
final class UpsertPageTranslationsService
{
    public function __invoke(string $pageId, array $translationsPayload): void
    {
        $supported = config('locale.supported', ['fa', 'en']);
        foreach ($translationsPayload as $locale => $payload) {
            if (!is_array($payload) || !in_array($locale, $supported, true)) {
                continue;
            }
            $title = isset($payload['title']) ? trim((string) $payload['title']) : null;
            $bodyHtml = isset($payload['body_html']) ? (string) $payload['body_html'] : null;
            $bodyHtml = $bodyHtml !== '' ? BodyHtmlSanitizer::sanitize($bodyHtml) : null;
            $seoTitle = isset($payload['seo_title']) ? trim((string) $payload['seo_title']) : null;
            $seoDescription = isset($payload['seo_description']) ? trim((string) $payload['seo_description']) : null;
            $slug = isset($payload['slug']) ? trim((string) $payload['slug']) : null;
            $slug = $slug === '' ? null : $slug;

            if ($slug !== null) {
                $slug = PageSlug::fromString($slug)->toString();
                $previous = SlugModel::query()->where('model_type', 'page')->where('model_id', $pageId)->where('locale', $locale)->value('slug');
                SlugModel::updateOrCreate(
                    ['model_type' => 'page', 'model_id' => $pageId, 'locale' => $locale],
                    ['slug' => $slug, 'status' => 'active']
                );
                foreach (array_filter([$previous, $slug]) as $changedSlug) {
                    foreach (PageCacheKeys::allForSlug($changedSlug) as $key) {
                        Cache::forget($key);
                    }
                }
            }

            PageTranslationModel::updateOrCreate(
                [
                    'page_id' => $pageId,
                    'locale' => $locale,
                ],
                [
                    'title' => $title,
                    'body_html' => $bodyHtml,
                    'seo_title' => $seoTitle !== '' ? $seoTitle : null,
                    'seo_description' => $seoDescription !== '' ? $seoDescription : null,
                    'translation_status' => $payload['translation_status'] ?? null,
                    'translation_provider' => $payload['translation_provider'] ?? null,
                ]
            );
        }

        $page = \Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage::find($pageId);
        if ($page !== null && $page->slug !== null) {
            foreach (PageCacheKeys::allForSlug($page->slug) as $key) {
                Cache::forget($key);
            }
        }
    }
}
