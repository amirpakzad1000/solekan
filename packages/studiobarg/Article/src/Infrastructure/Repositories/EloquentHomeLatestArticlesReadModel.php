<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Repositories;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Morilog\Jalali\Jalalian;
use Studiobarg\Article\Application\DTO\HomeLatestArticleDTO;
use Studiobarg\Article\Application\Repositories\HomeLatestArticlesReadModelInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;

final class EloquentHomeLatestArticlesReadModel implements HomeLatestArticlesReadModelInterface
{
    public function __construct(
        private readonly PublicMediaUrlResolverInterface $mediaUrlResolver,
        private readonly ?\Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager $cacheManager = null,
    ) {
    }

    private const CACHE_KEY_PREFIX = 'article.home.latest.v2.';
    private const CACHE_TTL_SECONDS = 3600;

    private function selectColumns(): array
    {
        return [
            'articles.id',
            'articles.published_at',
            'articles.category_id',
            'articles.author_id',
        ];
    }

    public function getHomeLatest(int $limit): array
    {
        $limit = max(1, min(20, $limit));
        $supportedLocales = config('locale.supported', ['fa', 'en']);
        $currentLocale = (string) app()->getLocale();
        $locale = in_array($currentLocale, $supportedLocales, true)
            ? $currentLocale
            : (string) (config('app.fallback_locale') ?: 'fa');

        $cacheKey = self::CACHE_KEY_PREFIX . $locale . '.' . $limit;

        $callback = fn (): array => $this->fetchAndMap($limit, $locale);

        if (!$this->cacheEnabled()) {
            return $callback();
        }

        $cacheMgr = $this->cacheManager ?? app(\Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager::class);
        return $cacheMgr->remember(
            key: $cacheKey,
            ttlSeconds: self::CACHE_TTL_SECONDS,
            callback: $callback,
            additionalTags: ['home_latest']
        );
    }

    private function fetchAndMap(int $limit, string $locale): array
    {
        $query = ArticleModel::published()->withPublicTranslation($locale)
            ->select($this->selectColumns())
            ->with(['category:id', 'category.translations', 'author:id,name,first_name,last_name', 'media'])
            ->leftJoin('article_translations as at_current', function ($join) use ($locale) {
                $join->on('articles.id', '=', 'at_current.article_id')
                    ->where('at_current.locale', '=', $locale);
            })
            ->leftJoin('slugs', function ($join) use ($locale) {
                $join->on('articles.id', '=', 'slugs.model_id')
                    ->where('slugs.model_type', '=', 'article')
                    ->where('slugs.locale', '=', $locale)
                    ->where('slugs.status', '=', 'active');
            })
            ->addSelect([
                'slugs.slug as resolved_slug',
                'at_current.title as translation_title',
                'at_current.excerpt as translation_excerpt',
                'at_current.short_description as translation_short_description',
            ]);

        $models = $query->orderByDesc('articles.published_at')->orderByDesc('articles.id')->limit($limit)->get();

        $dtos = [];
        foreach ($models as $model) {
            $dtos[] = $this->mapToDto($model, $locale);
        }
        return $dtos;
    }

    private function mapToDto(ArticleModel $model, string $locale): HomeLatestArticleDTO
    {
        $publishedAt = $model->published_at instanceof \Carbon\Carbon
            ? $model->published_at
            : ($model->published_at ? Carbon::parse($model->published_at) : null);

        $publishedAtLabel = $publishedAt ? $publishedAt->format('d M Y') : '';
        $publishedAtJalali = $publishedAt ? Jalalian::forge($publishedAt)->format('Y/m/d') : '';

        $title = (string) ($model->translation_title ?? '');
        $rawSlug = (string) ($model->resolved_slug ?? '');
        $slug = ArticleModel::toRouteSlug($rawSlug, $locale) ?? $rawSlug;

        $shortDescription = (string) (
            $model->translation_excerpt
            ?: $model->translation_short_description
            ?: ''
        );

        // ... (بقیه کدهای مپ کردن دسته‌بندی و نویسنده مانند قبل حفظ می‌شود)
        $categoryName = null;
        $categoryRouteParam = null;
        if ($model->relationLoaded('category') && $model->category !== null) {
            $categoryName = $model->category->relationLoaded('translations')
                ? ($model->category->translations->firstWhere('locale', $locale)?->name ?? $model->category->name)
                : ($model->category->name ?? null);
            $categoryRouteParam = $model->category->id ?? null;
        }

        $authorName = null;
        if ($model->relationLoaded('author') && $model->author !== null) {
            $author = $model->author;
            $authorName = $author->full_name ?? $author->name ?? trim(($author->first_name ?? '') . ' ' . ($author->last_name ?? '')) ?: null;
        }

        $imageUrl = $this->resolveImageUrl($model);
        $imageAlt = $title;

        return new HomeLatestArticleDTO(
            title: $title,
            slug: $slug,
            shortDescription: $shortDescription,
            publishedAtLabel: $publishedAtLabel,
            publishedAtJalali: $publishedAtJalali,
            categoryName: $categoryName,
            categoryRouteParam: (string) $categoryRouteParam,
            authorName: $authorName,
            imageUrl: $imageUrl,
            imageAlt: $imageAlt,
        );
    }

    private function resolveImageUrl(ArticleModel $model): string
    {
        $url = $this->mediaUrlResolver->resolveForModel($model, ['thumbnail', 'articles', 'banner', 'gallery'], 'public');
        if ($url !== null && $url !== '') {
            return $url;
        }

        $path = $model->thumbnail ?? $model->banner ?? null;
        if (is_string($path) && trim($path) !== '') {
            $path = ltrim($path, '/');
            return str_starts_with($path, 'storage/') ? $path : 'storage/' . $path;
        }

        return (string) config('media.placeholder_url', 'front/img/all-images/blog-img3.png');
    }

    private function cacheEnabled(): bool
    {
        return (bool) config('article.cache.enabled', true);
    }

    public static function cacheKeyPrefix(): string
    {
        return self::CACHE_KEY_PREFIX;
    }
}
