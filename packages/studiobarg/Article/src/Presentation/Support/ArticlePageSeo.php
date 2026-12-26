<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Seo\Application\DTOs\ContentSeoState;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Seo\Presentation\Support\SeoMeta;
use Studiobarg\Seo\Presentation\Support\SeoMetaFactory;
use Studiobarg\Seo\Presentation\Support\SeoMetaHelpers;

final class ArticlePageSeo
{
    public function __construct(private readonly ArticleSeoStateQuery $states)
    {
    }

    public function detail(ArticleModel $article, string $locale): SeoMeta
    {
        $states = $this->states->forArticle($article);
        $state = $states[$locale];
        $translation = $article->translationForLocale($locale);
        $alternates = [];
        if ($state->shouldIncludeInSitemap()) {
            foreach ($states as $language => $candidate) {
                if ($candidate->shouldIncludeInSitemap()) {
                    $alternates[$language] = $candidate->selfUrl;
                }
            }
        }
        $this->addDefault($alternates);
        return $this->fromState($state, $translation, $alternates);
    }

    /** Same metadata composition for the public page and the saved-content preview. */
    public function fromState(ContentSeoState $state, ArticleTranslationModel $translation, array $alternates = []): SeoMeta
    {
        $locale = $state->locale;
        $meta = SeoMetaFactory::fromConfig()->forArticleShow(
            $locale,
            (string) $translation->title,
            (string) ($translation->excerpt ?: strip_tags((string) $translation->body_html)),
            $state->canonicalUrl,
            $state->image,
            $state->metaTitle ?: null,
            $state->metaDescription ?: null,
            $alternates,
        );

        return new SeoMeta(
            title: $state->metaTitle ? SeoMetaHelpers::truncateTitle($state->metaTitle) : $meta->title,
            description: $meta->description,
            canonicalUrl: $state->canonicalUrl,
            robots: $state->robots,
            hreflangAlternates: $meta->hreflangAlternates,
            ogImage: $state->image,
            ogType: 'article',
            jsonLd: $state->schema,
            locale: $locale,
        );
    }

    public function listing(
        string $kind, string $locale, LengthAwarePaginator $articles,
        string $routeName, array $parameters = [], string $label = '',
        bool $filtered = false, ?string $categoryId = null,
    ): SeoMeta {
        $parameters['locale'] = $locale;
        $page = $articles->currentPage();
        $canonical = Route::has($routeName) ? $this->url($routeName, $parameters + ($page > 1 ? ['page' => $page] : [])) : null;
        $index = in_array($kind, ['index', 'category'], true)
            && !$filtered && $articles->perPage() === 12 && $articles->isNotEmpty() && $canonical !== null;
        $alternates = [];
        $categorySlugs = [];
        if ($kind === 'category' && $categoryId) {
            $categorySlugs = $this->categorySlugs($categoryId);
            if (isset($categorySlugs[$locale])) {
                $parameters['category'] = $categorySlugs[$locale];
                $canonical = $this->url($routeName, $parameters + ($page > 1 ? ['page' => $page] : []));
            } else {
                $index = false;
            }
        }
        if ($index && $page === 1) {
            foreach ((array) config('seo.locales', config('locale.supported', ['fa', 'en'])) as $language) {
                $query = ArticleModel::published()->withPublicTranslation($language);
                $localizedParams = ['locale' => $language];
                if ($kind === 'category') {
                    if (!$categoryId || !isset($categorySlugs[$language])) {
                        continue;
                    }
                    $query->where('category_id', $categoryId);
                    $localizedParams['category'] = $categorySlugs[$language];
                }
                if ($query->exists()) {
                    $alternates[$language] = $this->url($routeName, $localizedParams);
                }
            }
            $this->addDefault($alternates);
        }

        $factory = SeoMetaFactory::fromConfig();
        $meta = match ($kind) {
            'category' => $factory->forArticleCategory($locale, $label, $canonical, $alternates),
            'tag' => $factory->forArticleTag($locale, $label, $canonical),
            'archive' => $factory->forArticleArchive($locale, $label, $canonical),
            'search', 'author' => $factory->forArticleSearch($locale, $label, $canonical),
            default => $factory->forArticleIndex($locale, $canonical, $alternates),
        };

        return new SeoMeta(
            title: $kind === 'author' ? SeoMetaHelpers::truncateTitle(($locale === 'fa' ? 'مقالات نویسنده: ' : 'Articles by ') . $label) : $meta->title,
            description: $kind === 'author' ? SeoMetaHelpers::truncateDescription(($locale === 'fa' ? 'مقالات منتشرشده توسط ' : 'Published articles by ') . $label) : $meta->description,
            canonicalUrl: $canonical,
            robots: $index ? 'index,follow' : 'noindex,follow',
            hreflangAlternates: $meta->hreflangAlternates,
            locale: $locale,
        );
    }

    private function categorySlugs(string $categoryId): array
    {
        $category = DB::table('categories')->where('id', $categoryId)->where('is_active', true)->first();
        if (!$category) {
            return [];
        }
        $locales = DB::table('category_translations')->where('category_id', $categoryId)
            ->whereNotNull('name')->whereRaw("TRIM(name) <> ''")->pluck('locale')->all();
        $categoryModel = new \Studiobarg\Category\Infrastructure\EloquentCategory();
        $rows = DB::table('slugs')->where('model_id', $categoryId)
            ->whereIn('model_type', ['category', 'Category', get_class($categoryModel), $categoryModel->getMorphClass()])
            ->where('status', 'active')->whereIn('locale', $locales)->orderBy('updated_at')->get();
        $slugs = [];
        foreach ($rows as $row) {
            $slug = trim($row->slug, '/');
            if ($slug !== '' && !str_contains($slug, '/')) {
                $slugs[$row->locale] = $slug;
            }
        }
        return $slugs;
    }

    private function url(string $routeName, array $parameters): string
    {
        return rtrim((string) config('app.url'), '/') . '/' . ltrim(route($routeName, $parameters, false), '/');
    }

    private function addDefault(array &$alternates): void
    {
        if ($alternates) {
            $alternates['x-default'] = $alternates[config('app.fallback_locale', 'fa')] ?? reset($alternates);
        }
    }
}
