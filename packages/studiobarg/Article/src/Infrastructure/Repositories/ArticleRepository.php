<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Repositories;

use Illuminate\Support\Str;
use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Domain\Collections\ArticleCollection;
use Studiobarg\Article\Domain\Collections\PaginatedResult;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Article\Infrastructure\Persistence\Mappers\ArticleMapper;

class ArticleRepository implements ArticleRepositoryInterface
{
    /**
     * @throws \Exception
     */
    public function findById(string $id): ?Article
    {
        $model = ArticleModel::with(['translations', 'tags'])->find($id);
        return $model ? ArticleMapper::toDomain($model) : null;
    }

    /**
     * @throws \Exception
     */
    public function findByIdWithTrashed(string $id): ?Article
    {
        $model = ArticleModel::withTrashed()->with(['translations', 'tags'])->find($id);
        return $model ? ArticleMapper::toDomain($model) : null;
    }

    /**
     * @throws \Exception
     */
    public function findBySlug(string $slug, string $locale): ?Article
    {
        $candidates = ArticleModel::slugLookupCandidates($slug, $locale);
        $slugRepo = app()->bound(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
            ? app(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
            : null;

        if ($slugRepo) {
            $slugEntity = null;
            foreach ($candidates as $candidate) {
                $slugEntity = $slugRepo->findBySlug($candidate, $locale);
                if ($slugEntity) {
                    break;
                }
            }

            if (!$slugEntity) {
                foreach (config('locale.supported', ['fa', 'en']) as $loc) {
                    if ($loc === $locale) {
                        continue;
                    }
                    foreach (ArticleModel::slugLookupCandidates($slug, $loc) as $candidate) {
                        $slugEntity = $slugRepo->findBySlug($candidate, $loc);
                        if ($slugEntity) {
                            break 2;
                        }
                    }
                }
            }

            if ($slugEntity && in_array($slugEntity->getModelType(), ['article', 'Article', ArticleModel::class, Article::class, (new ArticleModel)->getMorphClass()])) {
                return $this->findById($slugEntity->getModelId());
            }
        }

        // Direct fallback via central slugs table
        $morphClass = (new ArticleModel)->getMorphClass();
        $articleModel = ArticleModel::select('articles.*')
            ->join('slugs', function ($join) use ($locale, $candidates, $morphClass) {
                $join->on('articles.id', '=', 'slugs.model_id')
                    ->whereIn('slugs.model_type', ['article', 'Article', ArticleModel::class, Article::class, $morphClass])
                    ->where('slugs.locale', '=', $locale)
                    ->whereIn('slugs.slug', $candidates);
            })
            ->with(['translations', 'tags', 'category', 'author', 'media'])
            ->first();

        return $articleModel ? ArticleMapper::toDomain($articleModel) : null;
    }

    /**
     * @throws \Exception
     */
    public function save(Article $article): Article
    {
        $model = ArticleMapper::toModel($article);
        $model->save();

        if ($article->getTags() !== null) {
            $model->tags()->sync($article->getTags());
        }

        ArticleMapper::syncTranslations($model, $article);

        return ArticleMapper::toDomain($model->fresh(['translations', 'tags']));
    }

    public function delete(string $id): bool
    {
        return ArticleModel::findOrFail($id)->delete();
    }

    public function paginate(int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::with(['translations', 'tags'])
            ->latest('created_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function findPublished(string $locale, int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::published()
            ->whereHas('translations', fn($q) => $q->where('locale', $locale)) // ← این خط مهم است
            ->with(['translations' => fn($q) => $q->where('locale', $locale)])
            ->latest('published_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function getTrashed(int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::onlyTrashed()
            ->with(['translations', 'tags'])
            ->latest('deleted_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage()
        );
    }

    public function restore(string $id): bool
    {
        return ArticleModel::onlyTrashed()->findOrFail($id)->restore();
    }

    public function forceDelete(string $id): bool
    {
        return ArticleModel::withTrashed()->findOrFail($id)->forceDelete();
    }

    public function updateStatus(string $id, string $status): bool
    {
        return ArticleModel::findOrFail($id)->update(['status' => $status]);
    }

    public function incrementViews(string $id): void
    {
        ArticleModel::findOrFail($id)->increment('views');
    }

    public function getArticlesByAuthor(string $authorId, string $locale, int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::where('author_id', $authorId)
            ->with(['translations' => fn($q) => $q->where('locale', $locale)])
            ->latest('created_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function findArticlesByTagSlug(string $tagSlug, string $locale, int $perPage = 20): PaginatedResult
    {
        $tagProvider = app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
        $tagId = $tagProvider->findTagIdBySlug($tagSlug, $locale);

        $query = ArticleModel::published()->withPublicTranslation($locale)
            ->with([
                'media',
                'category',
                'author',
                'translations' => fn($q) => $q->where('locale', $locale),
            ])
            ->latest('published_at');

        if ($tagId !== null) {
            $query->whereHas('tags', fn($q) => $q->where('tags.id', $tagId));
        } elseif (\Illuminate\Support\Facades\Schema::hasColumn('tags', 'slug')) {
            $query->whereHas('tags', fn($q) => $q->where('slug', $tagSlug));
        } else {
            $query->whereRaw('0 = 1');
        }

        $paginator = $query->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function findPublishedByYearMonth(?int $year, ?int $month, string $locale, int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::published()->withPublicTranslation($locale)
            ->when($year !== null, fn ($query) => $query->whereYear('published_at', $year))
            ->when($month !== null, fn ($query) => $query->whereMonth('published_at', $month))
            ->with(['translations' => fn($q) => $q->where('locale', $locale)])
            ->latest('published_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function getStats(): array
    {
        return [
            'total' => ArticleModel::count(),
            'published' => ArticleModel::published()->count(),
            'draft' => ArticleModel::where('status', 'draft')->count(),
            'scheduled' => ArticleModel::where('status', 'scheduled')->count(),];
    }

    public function slugExists(string $slug, string $locale, ?string $excludeId = null): bool
    {
        $query = \Illuminate\Support\Facades\DB::table('slugs')
            ->where('model_type', 'article')
            ->where('locale', $locale)
            ->where('slug', $slug);

        if ($excludeId) {
            $query->where('model_id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function findByCategory(string $categoryId, string $locale, int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::published()->withPublicTranslation($locale)
            ->where('category_id', $categoryId)
            ->with(['translations' => fn($q) => $q->where('locale', $locale), 'tags'])
            ->latest('published_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function search(string $query, string $locale, int $perPage = 20): PaginatedResult
    {
        $paginator = ArticleModel::published()->withPublicTranslation($locale)
            ->whereHas('translations', function ($q) use ($query, $locale) {
                $q->where('locale', $locale)
                    ->where(function ($q) use ($query) {
                        $q->where('title', 'like', "%{$query}%")
                            ->orWhere('body_html', 'like', "%{$query}%")
                            ->orWhere('excerpt', 'like', "%{$query}%");
                    });
            })
            ->with(['translations' => fn($q) => $q->where('locale', $locale), 'tags'])
            ->latest('published_at')
            ->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function findRelated(Article $article, string $locale, int $limit = 5): ArticleCollection
    {
        $categoryId = $article->getCategoryId();
        $tagIds = array_values(array_filter($article->getTags() ?? [], fn ($id) => is_string($id) && $id !== ''));

        if (!$categoryId && $tagIds === []) {
            return new ArticleCollection([]);
        }

        $query = ArticleModel::published()->withPublicTranslation($locale)
            ->where('id', '!=', $article->getId())
            ->where(function ($query) use ($categoryId, $tagIds) {
                if ($categoryId) {
                    $query->where('category_id', $categoryId);
                }
                if ($tagIds !== []) {
                    $query->orWhereHas('tags', fn ($tags) => $tags->whereIn('tags.id', $tagIds));
                }
            })
            ->with(['media', 'category', 'author', 'translations' => fn ($q) => $q->where('locale', $locale), 'tags']);

        if ($tagIds !== []) {
            $query->withCount(['tags as shared_tags_count' => fn ($tags) => $tags->whereIn('tags.id', $tagIds)])
                ->orderByDesc('shared_tags_count');
        }
        if ($categoryId) {
            $query->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$categoryId]);
        }

        $models = $query->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();

        return ArticleMapper::toCollection($models->all());
    }

    public function findPopular(string $locale, int $limit = 10): ArticleCollection
    {
        $models = ArticleModel::published()->withPublicTranslation($locale)
            ->with(['translations' => fn($q) => $q->where('locale', $locale), 'tags'])
            ->orderBy('views', 'desc')
            ->limit($limit)
            ->get();

        return ArticleMapper::toCollection($models->all());
    }

    public function findLatest(string $locale, int $limit = 5): ArticleCollection
    {
        $models = ArticleModel::published()->withPublicTranslation($locale)
            ->with(['translations' => fn($q) => $q->where('locale', $locale), 'tags'])
            ->latest('published_at')
            ->limit($limit)
            ->get();

        return ArticleMapper::toCollection($models->all());
    }

    public function searchWithFilters(
        ?string $query,
        ?array $categoryIds,
        ?array $authorIds,
        ?string $status,
        string $locale,
        int $perPage = 20
    ): PaginatedResult {
        $builder = ArticleModel::query()
            ->with(['translations' => fn($q) => $q->where('locale', $locale), 'tags']);

        if ($query) {
            $builder->whereHas('translations', function ($q) use ($query, $locale) {
                $q->where('locale', $locale)
                    ->where(function ($q) use ($query) {
                        $q->where('title', 'like', "%{$query}%")
                            ->orWhere('body_html', 'like', "%{$query}%")
                            ->orWhere('excerpt', 'like', "%{$query}%");
                    });
            });
        }

        if ($categoryIds) {
            $builder->whereIn('category_id', $categoryIds);
        }

        if ($authorIds) {
            $builder->whereIn('author_id', $authorIds);
        }

        if ($status) {
            $builder->where('status', $status);
        } else {
            $builder->published();
        }

        $paginator = $builder->latest('created_at')->paginate($perPage);

        return new PaginatedResult(
            items: ArticleMapper::toCollection($paginator->items()),
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage()
        );
    }

}
