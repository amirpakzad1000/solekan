<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Services;

use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Studiobarg\Page\Application\DTOs\PageForFrontViewModel;
use Studiobarg\Page\Domain\Repositories\PageFaqRepositoryInterface;
use Studiobarg\Page\Domain\Repositories\PageRepositoryInterface;
use Studiobarg\Page\Domain\ValueObjects\PageSlug;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Infrastructure\Support\PageCacheKeys;

/**
 * Application use-case: get a single page view model for front rendering by slug and locale.
 * Uses repository for data, applies SEO resolution (translation > seo_meta > fallback), caches result.
 * Media-ready: hero, gallery, sectionImages (about-us), faqs (contact-us).
 */
final class GetPageForFrontBySlugService
{
    private const EXCERPT_LENGTH = 155;

    public function __construct(
        private PageRepositoryInterface $repository,
        private PageFaqRepositoryInterface $faqRepository
    ) {
    }

    public function __invoke(string $slug, string $locale): ?PageForFrontViewModel
    {
        $slug = trim($slug);
        if ($slug === '') {
            return null;
        }

        $cacheKey = PageCacheKeys::forLocaleAndSlug($locale, $slug);
        $cached = Cache::get($cacheKey);
        if ($cached !== null && is_array($cached)) {
            return PageForFrontViewModel::fromArray($cached);
        }

        try {
            $pageSlug = PageSlug::fromString($slug);
        } catch (InvalidArgumentException) {
            return null;
        }

        $page = $this->repository->findBySlugAndLocale($pageSlug, $locale);
        if ($page === null) {
            return null;
        }

        $model = EloquentPage::where('id', $page->getId())
            ->with([
                'seoMeta',
                'media',
                'translations' => fn ($q) => $q->where('locale', $locale),
            ])
            ->first();

        if ($model === null) {
            return null;
        }

        $translation = $model->translations->first();
        $seoTitle = $this->resolveSeoTitle($model, $translation, $page->getTitle());
        $seoDescription = $this->resolveSeoDescription($model, $translation, $page->getContent(), $page->getTitle());

        $updatedAt = $model->updated_at !== null
            ? \DateTimeImmutable::createFromMutable($model->updated_at)
            : null;

        $viewModel = new PageForFrontViewModel(
            slug: $page->getSlug()->toString(),
            locale: $locale,
            title: $page->getTitle(),
            bodyHtml: $page->getContent(),
            seoTitle: $seoTitle,
            seoDescription: $seoDescription,
            heroImageUrl: $this->resolveHeroImageUrl($model),
            galleryImageUrls: $this->resolveGalleryImageUrls($model),
            sectionImages: $this->resolveSectionImages($model),
            faqs: $this->resolveFaqs($slug, $page->getId(), $locale),
            updatedAt: $updatedAt,
        );

        $ttl = (int) config('page.cache.ttl_seconds', 3600);
        Cache::put($cacheKey, $viewModel->toArray(), $ttl);

        return $viewModel;
    }

    private function resolveSeoTitle(?EloquentPage $model, mixed $translation, string $pageTitle): ?string
    {
        if ($translation !== null && isset($translation->seo_title) && trim((string) $translation->seo_title) !== '') {
            return trim((string) $translation->seo_title);
        }
        if ($model !== null && $model->seoMeta && trim($model->seoMeta->meta_title ?? '') !== '') {
            return trim($model->seoMeta->meta_title);
        }
        return $pageTitle !== '' ? $pageTitle : null;
    }

    private function resolveSeoDescription(?EloquentPage $model, mixed $translation, ?string $bodyHtml, string $pageTitle): ?string
    {
        if ($translation !== null && isset($translation->seo_description) && trim((string) $translation->seo_description) !== '') {
            return trim((string) $translation->seo_description);
        }
        if ($model !== null && $model->seoMeta && trim($model->seoMeta->meta_description ?? '') !== '') {
            return trim($model->seoMeta->meta_description);
        }
        $excerpt = $this->excerpt($bodyHtml ?? $pageTitle);
        return $excerpt !== '' ? $excerpt : null;
    }

    private function excerpt(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }
        $stripped = strip_tags($text);
        if (mb_strlen($stripped) <= self::EXCERPT_LENGTH) {
            return trim($stripped);
        }
        return trim(mb_substr($stripped, 0, self::EXCERPT_LENGTH)) . '…';
    }

    /**
     * Media-ready: EloquentPage does not implement HasMedia yet; return null until media is added.
     */
    private function resolveHeroImageUrl(EloquentPage $model): ?string
    {
        if (!method_exists($model, 'getFirstMedia')) {
            return null;
        }
        $media = $model->getFirstMedia('hero');
        return $media !== null ? $media->getUrl() : null;
    }

    /**
     * Media-ready: return gallery URLs when Page has media; otherwise [].
     */
    private function resolveGalleryImageUrls(EloquentPage $model): array
    {
        if (!method_exists($model, 'getMedia')) {
            return [];
        }
        $media = $model->getMedia('gallery');
        $urls = [];
        foreach ($media as $m) {
            $url = $m->getUrl();
            if ($url !== null && $url !== '') {
                $urls[] = $url;
            }
        }
        return $urls;
    }

    /**
     * Section images for About page only (key => url). Empty for other pages.
     */
    private function resolveSectionImages(EloquentPage $model): array
    {
        if ($model->slug !== EloquentPage::SLUG_ABOUT_US || !method_exists($model, 'getFirstMedia')) {
            return [];
        }
        $sectionImages = [];
        foreach (EloquentPage::ABOUT_SECTION_COLLECTIONS as $collection) {
            $media = $model->getFirstMedia($collection);
            if ($media !== null) {
                $url = $media->getUrl();
                if ($url !== null && $url !== '') {
                    $sectionImages[$collection] = $url;
                }
            }
        }
        return $sectionImages;
    }

    /**
     * FAQ items for Contact page only (slug contact-us). Empty for other pages.
     *
     * @return list<array{question: string, answer: string}>
     */
    private function resolveFaqs(string $slug, string $pageId, string $locale): array
    {
        if ($slug !== EloquentPage::SLUG_CONTACT_US) {
            return [];
        }
        return $this->faqRepository->listByPageAndLocale($pageId, $locale);
    }
}
