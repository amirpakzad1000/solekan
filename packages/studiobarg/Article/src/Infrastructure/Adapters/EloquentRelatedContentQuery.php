<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

/**
 * Read explicit and inferred relationships live. The same relation predicates are
 * used in both directions. No copied content, title matching or unrelated fallback.
 */
final class EloquentRelatedContentQuery implements RelatedContentQueryInterface
{
    public function forArticle(string $articleId, string $locale, int $limit = 3): array
    {
        $empty = ['services' => [], 'portfolios' => []];
        if (!ArticleContentLinks::available() || !$this->articles($locale)->whereKey($articleId)->exists()) {
            return $empty;
        }

        return $this->cardsForArticle($articleId, $locale, $limit);
    }

    /** For an already-authorized editorial source (including drafts); public targets only. */
    public function forEditorialArticle(string $articleId, string $locale, int $limit = 3): array
    {
        if (!ArticleContentLinks::available() || !ArticleModel::query()->whereKey($articleId)->exists()) {
            return ['services' => [], 'portfolios' => []];
        }

        return $this->cardsForArticle($articleId, $locale, $limit);
    }

    private function cardsForArticle(string $articleId, string $locale, int $limit): array
    {
        $services = $this->servicesForArticle($articleId, $locale);
        $serviceCards = [];
        if (Route::has('services.category.show') && Route::has('services.category.service.show')) {
            $serviceCards = $this->manualFirst(clone $services, 'article_service', 'service_id', 'article_id', $articleId)
                ->with(['translations', 'category', 'slugs' => $this->localizedSlug($locale)])
                ->orderBy('services.order')->orderBy('services.id')->limit($this->limit($limit))->get()
                ->map(function (ServiceModel $service) use ($locale): ?array {
                    $slug = $service->getSlugForLocale($locale);
                    if (!$slug) return null;
                    $categorySlug = $service->category?->slug;
                    $url = $categorySlug
                        ? route('services.category.service.show', ['locale' => $locale, 'category' => $categorySlug, 'service' => $slug])
                        : route('services.category.show', ['locale' => $locale, 'slug' => $slug]);
                    return $this->card($service, $locale, $url);
                })->filter()->values()->all();
        }

        $portfolioCards = [];
        if (Route::has('front.portfolios.show')) {
            $portfolios = $this->portfolios($locale)
                ->where(function ($query) use ($articleId, $services) {
                    $query->whereExists(DB::table('article_portfolio')->selectRaw('1')
                        ->whereColumn('article_portfolio.portfolio_id', 'portfolios.id')->where('article_id', $articleId))
                        ->orWhereExists(DB::table('portfolio_service')->selectRaw('1')
                            ->whereColumn('portfolio_service.portfolio_id', 'portfolios.id')
                            ->whereIn('service_id', (clone $services)->select('services.id')));
                });
            $portfolioCards = $this->manualFirst($portfolios, 'article_portfolio', 'portfolio_id', 'article_id', $articleId)
                ->with(['translations', 'slugs' => $this->localizedSlug($locale)])
                ->orderByDesc('portfolios.created_at')->orderBy('portfolios.id')->limit($this->limit($limit))->get()
                ->map(fn (PortfolioModel $portfolio) => $this->card($portfolio, $locale, $portfolio->url($locale)))
                ->filter()->values()->all();
        }

        return ['services' => $serviceCards, 'portfolios' => $portfolioCards];
    }

    public function forService(string $serviceId, string $locale, int $limit = 3): array
    {
        if (!ArticleContentLinks::available() || !Route::has('articles.show')) return [];

        $services = $this->services($locale)->whereKey($serviceId)
            ->where(fn ($query) => $this->matchArticleService($query))->selectRaw('1');
        $articles = $this->articles($locale)->whereExists($services);
        return $this->articleCards(
            $this->manualFirst($articles, 'article_service', 'article_id', 'service_id', $serviceId), $locale, $limit
        );
    }

    public function forPortfolio(string $portfolioId, string $locale, int $limit = 3): array
    {
        if (!ArticleContentLinks::available() || !Route::has('articles.show')
            || !$this->portfolios($locale)->whereKey($portfolioId)->exists()) return [];

        $services = $this->services($locale)
            ->whereExists(DB::table('portfolio_service')->selectRaw('1')
                ->whereColumn('portfolio_service.service_id', 'services.id')->where('portfolio_id', $portfolioId))
            ->where(fn ($query) => $this->matchArticleService($query))->selectRaw('1');

        $articles = $this->articles($locale)->where(function ($query) use ($portfolioId, $services) {
            $query->whereExists(DB::table('article_portfolio')->selectRaw('1')
                ->whereColumn('article_portfolio.article_id', 'articles.id')->where('portfolio_id', $portfolioId))
                ->orWhereExists($services);
        });

        return $this->articleCards(
            $this->manualFirst($articles, 'article_portfolio', 'article_id', 'portfolio_id', $portfolioId), $locale, $limit
        );
    }

    private function servicesForArticle(string $articleId, string $locale): Builder
    {
        return $this->services($locale)->whereExists(
            DB::table('articles')->selectRaw('1')->where('articles.id', $articleId)
                ->where(fn ($query) => $this->matchArticleService($query))
        );
    }

    /** Both articles and services are in scope, one of them as an outer query. */
    private function matchArticleService(Builder|QueryBuilder $query): void
    {
        $query->whereExists(DB::table('article_service')->selectRaw('1')
            ->whereColumn('article_service.article_id', 'articles.id')
            ->whereColumn('article_service.service_id', 'services.id'))
            ->orWhereExists(DB::table('article_tag')->selectRaw('1')
                ->join('service_tag', 'service_tag.tag_id', '=', 'article_tag.tag_id')
                ->whereColumn('article_tag.article_id', 'articles.id')
                ->whereColumn('service_tag.service_id', 'services.id'))
            ->orWhere(fn ($category) => $category->whereNotNull('articles.category_id')
                ->whereColumn('articles.category_id', 'services.category_id'));
    }

    private function articles(string $locale): Builder
    {
        return ArticleModel::query()->published()->withPublicTranslation($locale)
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale)
                ->where('translation_status', 'ready')->whereRaw("TRIM(title) <> ''"))
            ->whereExists($this->articleSlug($locale)->selectRaw('1'));
    }

    private function articleSlug(string $locale): QueryBuilder
    {
        return DB::table('slugs')->whereColumn('slugs.model_id', 'articles.id')
            ->whereIn('model_type', ['article', 'Article', ArticleModel::class,
                \Studiobarg\Article\Domain\Entities\Article::class, (new ArticleModel())->getMorphClass()])
            ->where('locale', $locale)->where('status', 'active')->whereNotNull('slug')->whereRaw("TRIM(slug) <> ''");
    }

    private function services(string $locale): Builder
    {
        return ServiceModel::query()->published()->whereHas('translations', $this->localizedTitle($locale))
            ->whereHas('slugs', $this->localizedSlug($locale));
    }

    private function portfolios(string $locale): Builder
    {
        return PortfolioModel::query()->where('status', true)->whereHas('translations', $this->localizedTitle($locale))
            ->whereHas('slugs', $this->localizedSlug($locale));
    }

    private function localizedTitle(string $locale): \Closure
    {
        return static fn ($query) => $query->where('locale', $locale)->whereNotNull('title')->whereRaw("TRIM(title) <> ''");
    }

    private function localizedSlug(string $locale): \Closure
    {
        return static fn ($query) => $query->where('locale', $locale)->where('status', 'active')
            ->whereNotNull('slug')->whereRaw("TRIM(slug) <> ''");
    }

    private function manualFirst(Builder $query, string $pivot, string $target, string $source, string $id): Builder
    {
        // Identifiers are internal constants from the three methods above; only the ID is user-derived.
        $table = $query->getModel()->getTable();
        return $query->orderByRaw("CASE WHEN EXISTS (SELECT 1 FROM {$pivot} WHERE {$pivot}.{$target} = {$table}.id AND {$pivot}.{$source} = ?) THEN 0 ELSE 1 END", [$id]);
    }

    private function articleCards(Builder $query, string $locale, int $limit): array
    {
        return $query->select('articles.*')->addSelect([
            'related_slug' => $this->articleSlug($locale)->select('slug')->orderBy('id')->limit(1),
        ])->with(['translations' => fn ($translation) => $translation->where('locale', $locale)->where('translation_status', 'ready')])
            ->orderByDesc('articles.published_at')->orderBy('articles.id')->limit($this->limit($limit))->get()
            ->map(function (ArticleModel $article) use ($locale): ?array {
                $slug = ArticleModel::toRouteSlug($article->related_slug, $locale);
                return $slug ? $this->card($article, $locale, route('articles.show', ['locale' => $locale, 'article' => $slug])) : null;
            })->filter()->values()->all();
    }

    private function card($model, string $locale, ?string $url): ?array
    {
        $title = trim((string) $model->translations->firstWhere('locale', $locale)?->title);
        return $title !== '' && $url ? ['id' => (string) $model->id, 'title' => $title, 'url' => $url] : null;
    }

    private function limit(int $limit): int
    {
        return max(1, min(6, $limit));
    }
}
