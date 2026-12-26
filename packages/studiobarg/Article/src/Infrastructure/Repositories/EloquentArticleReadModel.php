<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Article\Domain\Collections\PaginatedResult;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

final class EloquentArticleReadModel implements ArticleReadModelInterface
{
    public function list(ListArticlesQuery $query, string $locale): PaginatedResult
    {
        $builder = $this->listing($locale);

        if ($query->publishedOnly) {
            $builder->published()->withPublicTranslation($locale);
        }
        if ($query->publishedFrom !== null) {
            $builder->where('articles.published_at', '>=', $query->publishedFrom);
        }
        if ($query->publishedUntil !== null) {
            $builder->where('articles.published_at', '<', $query->publishedUntil);
        }
        if ($query->trashed) {
            $builder->onlyTrashed();
        }
        if ($query->status !== null) {
            $status = match ((string) $query->status) { '0' => 'draft', '1' => 'published', default => (string) $query->status };
            $builder->where('articles.status', $status);
        }
        if ($query->categoryIds) {
            $builder->whereIn('articles.category_id', $query->categoryIds);
        }
        if ($query->authorIds) {
            $builder->whereIn('articles.author_id', $query->authorIds);
        }
        if ($query->search !== null && $query->search !== '') {
            $builder->whereHas('translations', function ($q) use ($query, $locale) {
                $q->where('locale', $locale)
                    ->where(function ($q) use ($query) {
                        // به جای {$query} از {$query->search} استفاده شده است
                        $q->where('title', 'like', "%{$query->search}%")
                            ->orWhere('body_html', 'like', "%{$query->search}%")
                            ->orWhere('excerpt', 'like', "%{$query->search}%");
                    });
            });
        }

        $paginator = $builder->orderByDesc('articles.published_at')->orderByDesc('articles.id')->paginate($query->perPage);
        $dtos = collect($paginator->items())->map(fn (ArticleModel $model) => $this->mapModelToDto($model, $locale));

        return new PaginatedResult(
            items: $dtos,
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function getPopular(string $locale, int $limit = 5): array
    {
        $models = $this->listing($locale)->published()->withPublicTranslation($locale)
            ->orderByDesc('articles.views')
            ->orderByDesc('articles.published_at')
            ->orderByDesc('articles.id')
            ->limit($limit)->get();

        return $models->map(fn (ArticleModel $model) => $this->mapModelToDto($model, $locale))->all();
    }

    public function getLatest(string $locale, int $limit = 5): array
    {
        $models = $this->listing($locale)->published()->withPublicTranslation($locale)
            ->orderByDesc('articles.published_at')
            ->orderByDesc('articles.id')
            ->limit($limit)->get();

        return $models->map(fn (ArticleModel $model) => $this->mapModelToDto($model, $locale))->all();
    }

    public function getAdjacent(string $locale, string $articleId, string $publishedAt): array
    {
        $base = $this->listing($locale)->published()->withPublicTranslation($locale)
            ->where('articles.id', '!=', $articleId);

        // Previous = older; next = newer. The ID tie-breaker keeps navigation stable.
        $previous = (clone $base)->where(function ($query) use ($publishedAt, $articleId) {
            $query->where('articles.published_at', '<', $publishedAt)
                ->orWhere(fn ($sameTime) => $sameTime->where('articles.published_at', $publishedAt)
                    ->where('articles.id', '<', $articleId));
        })->orderByDesc('articles.published_at')->orderByDesc('articles.id')->first();

        $next = (clone $base)->where(function ($query) use ($publishedAt, $articleId) {
            $query->where('articles.published_at', '>', $publishedAt)
                ->orWhere(fn ($sameTime) => $sameTime->where('articles.published_at', $publishedAt)
                    ->where('articles.id', '>', $articleId));
        })->orderBy('articles.published_at')->orderBy('articles.id')->first();

        return [
            'previous' => $previous ? $this->mapModelToDto($previous, $locale) : null,
            'next' => $next ? $this->mapModelToDto($next, $locale) : null,
        ];
    }

    private function listing(string $locale): Builder
    {
        $morphClass = (new ArticleModel)->getMorphClass();

        return ArticleModel::query()
            ->with(['category', 'author', 'media', 'translations' => fn ($q) => $q->where('locale', $locale)])
            ->select('articles.*')
            ->addSelect(['current_slug' => DB::table('slugs')
                ->select('slug')
                ->whereColumn('slugs.model_id', 'articles.id')
                ->whereIn('slugs.model_type', [
                    'article', 'Article', ArticleModel::class,
                    \Studiobarg\Article\Domain\Entities\Article::class, $morphClass,
                ])
                ->where('slugs.locale', $locale)
                ->where('slugs.status', 'active')
                ->orderByRaw('CASE WHEN slugs.model_type = ? THEN 0 ELSE 1 END', [$morphClass])
                ->orderBy('slugs.id')
                ->limit(1)]);
    }

    private function mapModelToDto(ArticleModel $model, string $locale): ArticleDTO
    {
        $translation = $model->translations->first();

        $thumbnailUrl = function_exists('media_public_url_for_model') ? media_public_url_for_model($model, ['thumbnail', 'banner'], 'list') : null;
        $bannerUrl = function_exists('media_public_url_for_model') ? media_public_url_for_model($model, ['banner', 'thumbnail'], 'public') : null;

        $slug = $model->getAttribute('current_slug');
        if (empty($slug) && $translation !== null) {
            $slug = $translation->slug ?? $model->getSlugForLocale($locale, false);
        }
        // Normalize stored full paths ("en/articles/2026/11/slug") to route params.
        if (is_string($slug) && $slug !== '') {
            $slug = ArticleModel::toRouteSlug($slug, $locale) ?? $slug;
        }

        return new ArticleDTO(
            id:               (string) $model->id,
            authorId:         $model->author_id,
            status:           $model->status,
            publishedAt:      $model->published_at instanceof \Carbon\Carbon ? $model->published_at->format('Y-m-d H:i:s') : $model->published_at,
            categories:       [],
            tags:             [],
            categoryId:       $model->category_id,
            readingTime:      (int) $model->reading_time,
            views:            (int) $model->views,
            createdAt:        $model->created_at instanceof \Carbon\Carbon ? $model->created_at->format('Y-m-d H:i:s') : $model->created_at,
            updatedAt:        $model->updated_at instanceof \Carbon\Carbon ? $model->updated_at->format('Y-m-d H:i:s') : $model->updated_at,
            category:         $model->category,
            author:           $model->author,
            slug:             $slug,
            title:            $translation?->title,
            body:             $translation?->body_html,
            shortDescription: $translation?->short_description,
            excerpt:          $translation?->excerpt,
            thumbnail:        $thumbnailUrl ?? $model->thumbnail,
            banner:           $bannerUrl ?? $model->banner,
        );
    }
}
