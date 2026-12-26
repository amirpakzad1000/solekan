<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Article\Domain\Interfaces\ArticleFaqProvider;
use Studiobarg\Article\Domain\Interfaces\SpecialOfferProvider;
use Studiobarg\Article\Domain\Interfaces\PortfolioProvider;
use Studiobarg\Article\Domain\Services\ArticleDomainService;
use Studiobarg\Article\Domain\Events\ArticleUpdated;
use Studiobarg\Article\Domain\Events\ArticlePublished;
use Studiobarg\Article\Domain\Events\ArticleDeleted;
use Studiobarg\Article\Domain\Collections\PaginatedResult;
use Studiobarg\Article\Domain\Collections\ArticleCollection;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\DTO\ArticleDetailDTO;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;

class ArticleApplicationService
{
    public function __construct(
    private ArticleRepositoryInterface $repository,
    private ArticleDomainService $domainService,
    private ArticleFaqProvider $faqProvider,
    private SpecialOfferProvider $offerProvider,
    private PortfolioProvider $portfolioProvider,
    private EventDispatcherInterface $eventDispatcher,
    private ArticleCacheManager $cacheManager,
        ////private ?RelationshipLoaderInterface $relationshipLoader = null
    ) {
    }

    public function getArticles(int $perPage = 20): PaginatedResult
    {
        return $this->repository->paginate($perPage);
    }

    public function getPublishedArticles(int $perPage = 20): PaginatedResult
    {
        $locale = app()->getLocale() ?: 'fa';

        $paginator = ArticleModel::published()
            ->with(['category', 'author', 'translations' => fn($q) => $q->where('locale', $locale)])
            ->leftJoin('slugs', function ($join) use ($locale) {
                $join->on('articles.id', '=', 'slugs.model_id')
                    ->where('slugs.model_type', '=', 'article')
                    ->where('slugs.locale', '=', $locale);
            })
            ->select('articles.*', 'slugs.slug as current_slug')
            ->latest('published_at')
            ->paginate($perPage);

        $dtos = collect($paginator->items())->map(fn (ArticleModel $model) => $this->mapModelToDto($model, $locale));

        return new PaginatedResult(
            items: $dtos,
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

public function getArticleBySlug(string $slug, bool $publishedOnly = true, ?string $locale = null): ?ArticleDetailDTO
{
    $locale = $locale ?? app()->getLocale() ?: 'fa';
    $cacheKey = "article.slug.v2.{$locale}." . ($publishedOnly ? "public." : "all.") . md5($slug);
    $ttl = (int) config('article.cache.ttl', 3600);

    $detail = $this->cacheManager->remember(
        key: $cacheKey,
        ttlSeconds: $ttl,
        callback: function () use ($slug, $publishedOnly, $locale) {
            $article = $this->repository->findBySlug($slug, $locale);
            if ($article === null || ($publishedOnly && !$article->isPublished())) {
                return null;
            }
            return $this->buildArticleDetail($article, $locale);
        }
    );

    return $detail !== null && (!$publishedOnly || $detail->article->isPublished()) ? $detail : null;
}

// ۲. به‌روزرسانی متد getArticleById با کش هوشمند
public function getArticleById(string $id, ?string $locale = null): ?ArticleDetailDTO
{
    $locale = $locale ?? app()->getLocale() ?: 'fa';
    $cacheKey = "article.detail.{$id}.{$locale}";
    $ttl = (int) config('article.cache.ttl', 3600);

    return $this->cacheManager->remember(
        key: $cacheKey,
        ttlSeconds: $ttl,
        callback: function () use ($id, $locale) {
            $article = $this->repository->findById($id, $locale);
            if ($article === null) {
                return null;
            }
            return $this->buildArticleDetail($article, $locale);
        },
        additionalTags: ["article:{$id}"]
    );
}

    public function searchArticles(string $query, int $perPage = 20, ?string $locale = null): PaginatedResult
    {
        $locale = $locale ?? app()->getLocale() ?: 'fa';
        // ترتیب در ریپازیتوری: $query, $locale, $perPage
        return $this->repository->search($query, $locale, $perPage);
    }

    public function getArticlesByCategory(string $categoryId, int $perPage = 20): PaginatedResult
    {
        $locale = app()->getLocale() ?: 'fa';
        return $this->repository->findByCategory($categoryId, $locale, $perPage);
    }

    public function getArticlesByTagSlug(string $tagSlug, int $perPage = 20): PaginatedResult
    {
        $locale = app()->getLocale() ?: 'fa';
        return $this->repository->findArticlesByTagSlug($tagSlug, $locale, $perPage);
    }

    public function getArticlesByDate(int $year, ?int $month, ?string $locale = null, int $perPage = 20): PaginatedResult
    {
        $locale = $locale ?? app()->getLocale() ?: 'fa';
        return $this->repository->findPublishedByYearMonth($year, $month, $locale, $perPage);
    }

// نکته: نوع status به ?string تغییر کرد تا با ریپازیتوری همخوانی داشته باشد
    public function searchWithFilters(?string $query, ?array $categoryIds, ?array $authorIds, ?string $status, int $perPage = 20): PaginatedResult
    {
        $locale = app()->getLocale() ?: 'fa';
        return $this->repository->searchWithFilters($query, $categoryIds, $authorIds, $status, $locale, $perPage);
    }

    public function getTrashedArticles(int $perPage = 20): PaginatedResult
    {
        return $this->repository->getTrashed($perPage);
    }

    public function restoreArticle(string $id): bool
    {
        return $this->repository->restore($id);
    }

    public function forceDeleteArticle(string $id): bool
    {
        $article = $this->repository->findByIdWithTrashed($id);

        if ($article === null) {
            return false;
        }

        $result = $this->repository->forceDelete($id);

        if ($result) {
            $this->eventDispatcher->dispatch(new ArticleDeleted($article, true));
        }

        return $result;
    }

    public function toggleArticleStatus(string $id): bool
    {
        $article = $this->repository->findById($id);

        if ($article === null) {
            return false;
        }

        $wasPublished = $article->isPublished();
        $result = $this->repository->toggleStatus($id);

        if ($result) {
            $updatedArticle = $this->repository->findById($id);
            if ($updatedArticle !== null) {

                // اصلاح ارسال رویداد ArticleUpdated
                $locale = app()->getLocale() ?: 'fa';
                $translation = $updatedArticle->getTranslation($locale);

                $this->eventDispatcher->dispatch(new ArticleUpdated(
                    articleId: $updatedArticle->getId(),
                    title: $translation ? $translation->title : '',
                    locale: $locale,
                    updatedAt: $updatedArticle->getUpdatedAt(),
                    titleChanged: false,
                    changedFields: ['status'],
                    slug: null
                ));

                if (!$wasPublished && $updatedArticle->isPublished()) {
                    $this->eventDispatcher->dispatch(new ArticlePublished($updatedArticle));
                }
            }
        }

        return $result;
    }

    public function updateArticleStatus(string $id, string $status): bool
    {
        $article = $this->repository->findById($id);

        if ($article === null) {
            return false;
        }

        $wasPublished = $article->isPublished();
        $result = $this->repository->updateStatus($id, $status);

        if ($result) {
            $updatedArticle = $this->repository->findById($id);
            if ($updatedArticle !== null) {

                // اصلاح ارسال رویداد ArticleUpdated
                $locale = app()->getLocale() ?: 'fa';
                $translation = $updatedArticle->getTranslation($locale);

                $this->eventDispatcher->dispatch(new ArticleUpdated(
                    articleId: $updatedArticle->getId(),
                    title: $translation ? $translation->title : '',
                    locale: $locale,
                    updatedAt: $updatedArticle->getUpdatedAt(),
                    titleChanged: false,
                    changedFields: ['status'],
                    slug: null
                ));

                if (!$wasPublished && $updatedArticle->isPublished()) {
                    $this->eventDispatcher->dispatch(new ArticlePublished($updatedArticle));
                }
            }
        }

        return $result;
    }

    public function incrementArticleViews(string $id): void
    {
        \Studiobarg\Article\Infrastructure\Jobs\IncrementArticleViewsJob::dispatch($id);
    }

    public function getArticlesByAuthor(string $authorId, int $perPage = 20): PaginatedResult
    {
        $locale = app()->getLocale() ?: 'fa';
        return $this->repository->getArticlesByAuthor($authorId, $locale, $perPage);
    }

    public function getArticleStats(): array
    {
        return $this->repository->getStats();
    }

    public function createArticle(array $data): ArticleDTO
    {
        $articleModel = new ArticleModel([
            'author_id' => $data['author_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'published_at' => $data['published_at'] ?? null,
            'is_featured' => $data['is_featured'] ?? false,
            'priority' => $data['priority'] ?? 0,
        ]);
        $articleModel->save();

        $savedArticle = $this->repository->findById($articleModel->id);
        if ($savedArticle->isPublished()) {
            $this->eventDispatcher->dispatch(new ArticlePublished($savedArticle));
        }

        return ArticleDTO::fromEntity($savedArticle);
    }

    public function updateArticle(string $id, array $data): ArticleDTO
    {
        $articleModel = ArticleModel::find($id);

        if ($articleModel === null) {
            throw new \InvalidArgumentException("Article with ID {$id} not found");
        }

        $changedFields = [];

        if (isset($data['status'])) {
            $articleModel->status = $data['status'];
            $changedFields[] = 'status';
        }
        if (isset($data['category_id'])) {
            $articleModel->category_id = $data['category_id'];
        }
        if (isset($data['published_at'])) {
            $articleModel->published_at = $data['published_at'];
        }
        if (isset($data['is_featured'])) {
            $articleModel->is_featured = $data['is_featured'];
        }

        $articleModel->save();

        foreach ($data['translations'] ?? [] as $locale => $translation) {
            $translationModel = ArticleTranslationModel::firstOrNew([
                'article_id' => $id,
                'locale' => $locale,
            ]);

            if (isset($translation['title'])) {
                $translationModel->title = $translation['title'];
                $changedFields[] = "title_{$locale}";
            }
            if (isset($translation['body_html'])) {
                $translationModel->body_html = $translation['body_html'];
                $readingTime = $this->domainService->calculateReadingTime($translation['body_html']);
                if ($locale === app()->getLocale()) {
                    $articleModel->reading_time = $readingTime;
                    $articleModel->save();
                }
            }
            if (isset($translation['excerpt'])) {
                $translationModel->excerpt = $translation['excerpt'];
            }
            if (isset($translation['body_delta'])) {
                $translationModel->body_delta = $translation['body_delta'];
            }

            $translationModel->save();
        }

        $updatedArticle = $this->repository->findById($id);

        // اصلاح ارسال رویداد ArticleUpdated
        $locale = app()->getLocale() ?: 'fa';
        $translation = $updatedArticle->getTranslation($locale);

        $this->eventDispatcher->dispatch(new ArticleUpdated(
            articleId: $updatedArticle->getId(),
            title: $translation ? $translation->title : '',
            locale: $locale,
            updatedAt: $updatedArticle->getUpdatedAt(),
            titleChanged: in_array("title_{$locale}", $changedFields) || in_array('title', $changedFields),
            changedFields: $changedFields,
            slug: null
        ));

        return ArticleDTO::fromEntity($updatedArticle);
    }

    public function deleteArticle(string $id): bool
    {
        $article = $this->repository->findById($id);

        if ($article === null) {
            return false;
        }

        $result = $this->repository->delete($id);

        if ($result) {
            $this->eventDispatcher->dispatch(new ArticleDeleted($article, false));
        }

        return $result;
    }

    public function getPopularArticles(int $limit = 10): ArticleCollection
    {
        $locale = app()->getLocale();
        return $this->repository->findPopular($locale, $limit);
    }

    public function getLatestArticles(int $limit = 5): ArticleCollection
    {
        $locale = app()->getLocale();
        return $this->repository->findLatest($locale, $limit);
    }

    public function getRelatedArticles(string $articleId, int $limit = 5): ArticleCollection
    {
        $article = $this->repository->findById($articleId);
        $locale = app()->getLocale();
        if ($article === null) {
            return new ArticleCollection([]);
        }
        return $this->repository->findRelated($article, $locale, $limit);
    }

    private function buildArticleDetail(Article $article, string $locale): ArticleDetailDTO
    {
        $articleId = $article->getId();
        $categoryId = $article->getCategoryId();

        $faqs = $this->faqProvider->getFaqs($articleId, $locale);
        $specialOffers = $this->offerProvider->getOffersForArticle($articleId);
        $portfolios = $categoryId
            ? $this->portfolioProvider->getPortfoliosByCategory($categoryId, 6)
            : [];

        $eloquentModel = ArticleModel::with(['category', 'author', 'translations'])->find($articleId);
        $category = $eloquentModel?->category;
        $author = $eloquentModel?->author;

        // ✅ استخراج اسلاگ برای این لوکال از جدول متمرکز slugs
        $morphClass = (new ArticleModel)->getMorphClass();
        $slug = \Illuminate\Support\Facades\DB::table('slugs')
            ->whereIn('model_type', ['article', 'Article', ArticleModel::class, \Studiobarg\Article\Domain\Entities\Article::class, $morphClass])
            ->where('model_id', $articleId)
            ->where('locale', $locale)
            ->value('slug');

        if (!$slug) {
            $slug = \Illuminate\Support\Facades\DB::table('slugs')
                ->whereIn('model_type', ['article', 'Article', ArticleModel::class, \Studiobarg\Article\Domain\Entities\Article::class, $morphClass])
                ->where('model_id', $articleId)
                ->value('slug');
        }

        // Strip "{locale}/articles/" so route('articles.show') does not duplicate the prefix.
        if (is_string($slug) && $slug !== '') {
            $slug = ArticleModel::toRouteSlug($slug, $locale) ?? $slug;
        }

        $articleDto = ArticleDTO::fromEntity(
            article: $article,
            category: $category,
            author: $author,
            locale: $locale,
            slug: $slug // ✅ پاس دادن صریح اسلاگ
        );

        return new ArticleDetailDTO(
            article: $articleDto,
            faqs: $faqs,
            specialOffers: $specialOffers,
            portfolios: $portfolios,
            eloquentModel: $eloquentModel
        );
    }
}