<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Front;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Studiobarg\Article\Presentation\Http\Support\ArticleListFilters;
use Studiobarg\Article\Presentation\ViewModels\ArticleReadingContent;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Collection;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\Handlers\GetArticleDetailHandler;
use Studiobarg\Article\Application\Handlers\ListArticlesHandler;
use Studiobarg\Article\Application\Queries\GetArticleDetailQuery;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Article\Application\Services\ArticleApplicationService;
use Studiobarg\Article\Domain\Contracts\ArticleAuthorProviderInterface;
use Studiobarg\Article\Domain\Contracts\ArticleCategoryQueryInterface;
use Studiobarg\Article\Domain\Contracts\ArticleCommentSchemaInterface;
use Studiobarg\Article\Domain\Contracts\ArticleSeoServiceInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Presentation\Adapters\PaginatorAdapter;
use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel;
use Studiobarg\Article\Presentation\Support\ArticlePageSeo;

class ArticleController extends BaseController
{
    public function __construct(
        private readonly ListArticlesHandler $listHandler,
        private readonly GetArticleDetailHandler $getDetailHandler,
        private readonly ArticleApplicationService $applicationService,
        private readonly ArticleReadModelInterface $readModel,
        private readonly ArticleCategoryQueryInterface $categoryQuery,
        private readonly ArticleAuthorProviderInterface $authorProvider,
        private readonly ArticleSeoServiceInterface $seoService,
        private readonly ArticleCommentSchemaInterface $commentSchema,
        private readonly ?\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $tagProvider = null,
    ) {
    }

    private function getTagProvider(): \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface
    {
        return $this->tagProvider ?? app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
    }

    public function index(Request $request): View
    {
        $perPage = ArticleListFilters::perPage($request);
        $categoryId = ArticleListFilters::identifier($request, 'category_id');
        $authorId = ArticleListFilters::identifier($request, 'author_id');
        $search = ArticleListFilters::search($request, 'search');

        $query = ListArticlesQuery::published($perPage);

        if ($search !== null) {
            $query = ListArticlesQuery::publishedSearch($search, $perPage);
        } elseif ($categoryId) {
            $query = new ListArticlesQuery(categoryIds: [$categoryId], perPage: $perPage, publishedOnly: true);
        } elseif ($authorId) {
            $query = new ListArticlesQuery(authorIds: [$authorId], perPage: $perPage, publishedOnly: true);
        }

        $result = $this->listHandler->handle($query);
        $articles = PaginatorAdapter::toLaravelPaginator($result);

        $articles->setCollection(
            Collection::make($articles->items())
                ->map(fn (ArticleDTO $dto) => FrontArticleViewModel::fromDto($dto, renderBody: false))
                ->values()
        );

        $locale = app()->getLocale() ?: config('locale.default', 'fa');
        $categories = $this->getCategories();

        $popularArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getPopular($locale, 5));
        $recentArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getLatest($locale, 5));

        $filters = array_filter(['search' => $search, 'category_id' => $categoryId, 'author_id' => $authorId]);
        $pageSeo = app(ArticlePageSeo::class)->listing('index', $locale, $articles, 'articles.index',
            $filters + ($perPage !== 12 ? ['per_page' => $perPage] : []), filtered: $filters !== []);
        $seoMetaArray = ['pageSeo' => $pageSeo] + $pageSeo->toViewArray();

        return view('article::front.article.index', array_merge(
            compact('articles', 'categories', 'popularArticles', 'recentArticles'),
            $seoMetaArray
        ));
    }

    public function show(string $locale, ArticleModel $article): View
    {
        $article->loadMissing(['author', 'translations']);
        $translation = $article->translationForLocale($locale);
        if (!$translation || $translation->translation_status !== 'ready' || !filled($translation->title)) {
            abort(404);
        }
        // Check the route-bound record as well as the potentially cached detail DTO.
        if ($article->status !== 'published' || !$article->published_at || $article->published_at->isFuture() || $article->scheduled_at?->isFuture()) {
            abort(404);
        }

        $articleDetail = $this->getDetailHandler->handle(
            GetArticleDetailQuery::byId((string) $article->id)
        );

        if ($articleDetail === null || !$articleDetail->article->isPublished()) {
            abort(404);
        }

        // Owner-operated technical audits should not inflate editorial view statistics.
        // This user-agent check is only an analytics exclusion, never an authorization bypass.
        if (request()->userAgent() !== 'StudioBargSeoAudit/1.0') {
            $this->applicationService->incrementArticleViews($articleDetail->article->id);
        }
        $articleVm = FrontArticleViewModel::fromDto($articleDetail->article, $articleDetail->eloquentModel);

        $readingContent = ArticleReadingContent::fromHtml($articleVm->body);
        $adjacent = $this->readModel->getAdjacent($locale, $articleVm->id, (string) $articleDetail->article->publishedAt);
        $previousArticle = $adjacent['previous'] ? FrontArticleViewModel::fromDto($adjacent['previous'], renderBody: false) : null;
        $nextArticle = $adjacent['next'] ? FrontArticleViewModel::fromDto($adjacent['next'], renderBody: false) : null;

        // A view-count update can touch articles.updated_at; use the translation timestamp.
        $contentUpdatedAt = $translation->updated_at;
        if (!$contentUpdatedAt || !$article->published_at || $contentUpdatedAt->lte($article->published_at)) {
            $contentUpdatedAt = null;
        }
        $authorProfile = $article->author && $articleVm->authorName
            ? [
                'name' => $articleVm->authorName,
                'avatar' => $article->author->avatar_url ?? null,
                'bio' => \Illuminate\Support\Str::limit(strip_tags((string) ($article->author->bio ?? '')), 360),
            ]
            : null;

        $relatedArticles = [];
        $relatedEntities = $this->applicationService->getRelatedArticles((string) $articleDetail->article->id, 3);
        $relatedIds = [];
        foreach ($relatedEntities as $relItem) {
            $relatedIds[] = (string) (is_object($relItem) ? ($relItem->id ?? $relItem->getId()) : $relItem);
        }
        if (!empty($relatedIds)) {
            $relatedModels = ArticleModel::with([
                'media',
                'category',
                'author',
                'translations' => fn($q) => $q->where('locale', $locale),
            ])->published()->withPublicTranslation($locale)->whereIn('id', $relatedIds)->get()->keyBy('id');

            foreach ($relatedEntities as $relItem) {
                $id = (string) (is_object($relItem) ? ($relItem->id ?? $relItem->getId()) : $relItem);
                $model = $relatedModels->get($id);
                if ($model) {
                    $dto = ArticleDTO::fromModel($model, $locale);
                    $relatedArticles[] = FrontArticleViewModel::fromDto($dto, $model, renderBody: false);
                }
            }
        }

        $popularArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getPopular($locale, 5));
        $recentArticles  = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getLatest($locale, 5));
        $tagsData        = $this->resolveTagsDataForArticle($articleDetail->article->tags ?? [], $locale);
        $tagsData        = array_values(array_filter($tagsData, fn($t) => !empty($t['name']) && !empty($t['slug'])));
        $tagSlugs        = [];
        foreach ($tagsData as $tItem) {
            $tagSlugs[$tItem['id']]   = $tItem['slug'];
            $tagSlugs[$tItem['name']] = $tItem['slug'];
        }

        $commentsData    = null;
        $ratingSummary   = null;

        if (class_exists(\Studiobarg\Comments\Application\Handlers\ListTargetCommentsHandler::class)) {
            $commentsData = app(\Studiobarg\Comments\Application\Handlers\ListTargetCommentsHandler::class)
                ->handle(new \Studiobarg\Comments\Application\Queries\ListTargetCommentsQuery(
                    targetType: 'article',
                    targetId:   (string) $articleDetail->article->id,
                    sort:       'newest',
                    perPage:    10,
                    page:       1,
                ));

            $ratingSummary = app(\Studiobarg\Comments\Application\Handlers\GetTargetRatingSummaryHandler::class)
                ->handle(new \Studiobarg\Comments\Application\Queries\GetTargetRatingSummaryQuery(
                    targetType: 'article',
                    targetId:   (string) $articleDetail->article->id,
                ));
        }

        $pageSeo = app(ArticlePageSeo::class)->detail($article, $locale);
        $canonicalUrl = $pageSeo->canonicalUrl;
        $categories = $this->getCategories();

        $relatedContent = ['services' => [], 'portfolios' => []];
        try {
            if (app()->bound(RelatedContentQueryInterface::class)) {
                $relatedContent = app(RelatedContentQueryInterface::class)->forArticle((string) $article->id, $locale);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return view('article::front.article.show', compact(
            'article', 'articleDetail', 'articleVm', 'relatedArticles', 'tagSlugs', 'tagsData',
            'popularArticles', 'recentArticles', 'categories', 'commentsData', 'ratingSummary',
            'canonicalUrl', 'pageSeo',
            'readingContent', 'previousArticle', 'nextArticle', 'contentUpdatedAt', 'authorProfile', 'relatedContent'
        ));
    }

    public function category(string $locale, $category, Request $request): View
    {
        if (! is_object($category)) {
            $slugOrId = (string) $category;
            $category = $this->categoryQuery->findByIdOrSlug($slugOrId, $locale);
            if ($category === null) abort(404);
        }

        $perPage = ArticleListFilters::perPage($request);
        $query = new ListArticlesQuery(categoryIds: [$category->id], perPage: $perPage, publishedOnly: true);

        $result = $this->listHandler->handle($query);
        $articles = PaginatorAdapter::toLaravelPaginator($result);
        $articles->setCollection(
            Collection::make($articles->items())
                ->map(fn (ArticleDTO $dto) => FrontArticleViewModel::fromDto($dto, renderBody: false))
                ->values()
        );

        $categories = $this->getCategories();
        $popularArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getPopular($locale, 5));
        $recentArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getLatest($locale, 5));

        $categoryName = is_object($category) ? ($category->name ?? __('article::front.uncategorized')) : __('article::front.uncategorized');
        $categoryParam = is_object($category) ? ($category->slug ?? (string) $category->id) : $category;
        $pageSeo = app(ArticlePageSeo::class)->listing('category', $locale, $articles, 'articles.category',
            ['category' => $categoryParam] + ($perPage !== 12 ? ['per_page' => $perPage] : []), (string) $categoryName, categoryId: (string) $category->id);
        $seoMetaArray = ['pageSeo' => $pageSeo] + $pageSeo->toViewArray();

        return view('article::front.article.category', array_merge(
            compact('articles', 'category', 'categories', 'popularArticles', 'recentArticles'),
            $seoMetaArray
        ));
    }

    public function author(string $locale, Request $request): View
    {
        $authorId = ArticleListFilters::identifier($request, 'author_id');
        $perPage = ArticleListFilters::perPage($request);

        if (!$authorId) abort(404);

        $query = new ListArticlesQuery(authorIds: [$authorId], perPage: $perPage, publishedOnly: true);
        $result = $this->listHandler->handle($query);
        $articles = PaginatorAdapter::toLaravelPaginator($result);

        $articles->setCollection(
            Collection::make($articles->items())
                ->map(fn (ArticleDTO $dto) => FrontArticleViewModel::fromDto($dto, renderBody: false))
                ->values()
        );

        $author = $this->authorProvider->findAuthor($authorId);
        if ($author === null) {
            abort(404);
        }

        $categories = $this->getCategories();
        $popularArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getPopular($locale, 5));
        $recentArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getLatest($locale, 5));

        $pageSeo = app(ArticlePageSeo::class)->listing('author', $locale, $articles, 'articles.author',
            ['author_id' => $authorId] + ($perPage !== 12 ? ['per_page' => $perPage] : []), (string) ($author->name ?? $author->full_name ?? ''));
        return view('article::front.article.author', compact('articles', 'author', 'categories', 'popularArticles', 'recentArticles', 'pageSeo'));
    }

    public function archive(string $locale, Request $request, string $year, ?string $month = null): View
    {
        $yearNumber = (int) $year;
        $monthNumber = $month === null ? 1 : (int) $month;
        if ($yearNumber < 1000 || $yearNumber > 9998 || !checkdate($monthNumber, 1, $yearNumber)) {
            abort(404);
        }

        // Existing archive links use Gregorian publishedAtYear/publishedAtMonth.
        $from = CarbonImmutable::create($yearNumber, $monthNumber, 1, 0, 0, 0, config('app.timezone'));
        $until = $month === null ? $from->addYear() : $from->addMonth();
        $query = ListArticlesQuery::publishedArchive(
            $from->format('Y-m-d H:i:s'), $until->format('Y-m-d H:i:s'), ArticleListFilters::perPage($request)
        );
        $articles = PaginatorAdapter::toLaravelPaginator($this->listHandler->handle($query));
        $articles->setCollection(Collection::make($articles->items())
            ->map(fn (ArticleDTO $dto) => FrontArticleViewModel::fromDto($dto, renderBody: false))->values());

        $archiveLabel = $month === null ? (string) $yearNumber : sprintf('%04d/%02d', $yearNumber, $monthNumber);
        $archiveLabel .= ' ' . __('article::messages.archive.calendar');
        $routeParams = ['locale' => $locale, 'year' => $yearNumber];
        if ($month !== null) {
            $routeParams['month'] = $monthNumber;
        }
        $pageSeo = app(ArticlePageSeo::class)->listing('archive', $locale, $articles, 'articles.archive', $routeParams, $archiveLabel);
        $canonicalUrl = $pageSeo->canonicalUrl;
        $seoMetaArray = ['pageSeo' => $pageSeo] + $pageSeo->toViewArray();

        return view('article::front.article.archive', array_merge(
            compact('articles', 'archiveLabel', 'canonicalUrl'), $seoMetaArray
        ));
    }

    public function search(Request $request): RedirectResponse|View
    {
        $search = ArticleListFilters::search($request, 'q');
        $perPage = ArticleListFilters::perPage($request);
        $locale = app()->getLocale() ?: config('locale.default', 'fa');

        if ($search === null) {
            return redirect()->route('articles.index', ['locale' => $locale]);
        }

        $query = ListArticlesQuery::publishedSearch($search, $perPage);
        $result = $this->listHandler->handle($query);
        $articles = PaginatorAdapter::toLaravelPaginator($result);

        $articles->setCollection(
            Collection::make($articles->items())
                ->map(fn (ArticleDTO $dto) => FrontArticleViewModel::fromDto($dto, renderBody: false))
                ->values()
        );

        $categories = $this->getCategories();
        $popularArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getPopular($locale, 5));
        $recentArticles = array_map(fn($dto) => FrontArticleViewModel::fromDto($dto, renderBody: false), $this->readModel->getLatest($locale, 5));

        $pageSeo = app(ArticlePageSeo::class)->listing('search', $locale, $articles, 'articles.search',
            ['q' => $search] + ($perPage !== 12 ? ['per_page' => $perPage] : []), $search);
        $seoMetaArray = ['pageSeo' => $pageSeo] + $pageSeo->toViewArray();

        return view('article::front.article.search', array_merge(
            compact('articles', 'search', 'categories', 'popularArticles', 'recentArticles'),
            $seoMetaArray
        ));
    }

    // متدهای rss, sitemap, getCategories, resolveTagsDataForArticle
    public function rss(): Response { return response('RSS feed not available.', 410)->header('Content-Type', 'text/plain; charset=utf-8')->header('X-Robots-Tag', 'noindex'); }
    public function sitemap(): RedirectResponse|Response { $mode = config('seo.sitemap.article_endpoint.mode', 'redirect'); if ($mode === 'disabled') { return response('', 404)->header('X-Robots-Tag', 'noindex'); } $baseUrl = rtrim(config('app.url', ''), '/'); return redirect()->away($baseUrl . '/storage/sitemaps/sitemap-article.xml', 301); }
    private function getCategories() { $categories = $this->categoryQuery->getCategoriesWithArticleCount(); return $categories instanceof Collection ? $categories : collect($categories); }

    /**
     * @param array<int, string> $rawTags
     * @return array<int, array{id: string, name: string, slug: string}>
     */
    private function resolveTagsDataForArticle(array $rawTags, string $locale): array
    {
        return $this->getTagProvider()->getTagsForArticle($rawTags, $locale);
    }

}
