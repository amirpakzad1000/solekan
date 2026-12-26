<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\ViewModels;

use Carbon\Carbon;
use Morilog\Jalali\Jalalian;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Illuminate\Support\Facades\Route;

final class FrontArticleViewModel
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly string $metaDescription,
        public readonly string $shortDescription,
        public readonly string $body,
        public readonly int $readingTime,
        public readonly int $views,
        public readonly string $publishedAtIso,
        public readonly string $publishedAtLabel,
        public readonly string $publishedAtJalali,
        public readonly int $publishedAtYear,
        public readonly int $publishedAtMonth,
        public readonly string $cardImagePath,
        public readonly string $heroImagePath,
        public readonly ?string $categoryName,
        public readonly ?string $categoryRouteParam,
        public readonly ?string $authorName,
        public readonly ?string $authorId,
    ) {
    }

    public static function fromDto(ArticleDTO $dto, ?ArticleModel $eloquentModel = null, bool $renderBody = true): self
    {
        $publishedAtIso = $dto->publishedAt ?: $dto->createdAt;
        $publishedAt = $publishedAtIso ? Carbon::parse($publishedAtIso) : null;
        $publishedAtLabel = $publishedAt ? $publishedAt->format('d M Y') : '';
        $publishedAtJalali = $publishedAt ? Jalalian::forge($publishedAt)->format('Y/m/d') : '';
        $publishedAtYear = $publishedAt ? (int) $publishedAt->format('Y') : 0;
        $publishedAtMonth = $publishedAt ? (int) $publishedAt->format('n') : 0;

        $cardImagePath = self::fallbackCardImagePath();
        $heroImagePath = self::fallbackHeroImagePath();

        $thumbnailStoragePath = self::toStoragePathOrNull($dto->thumbnail);
        $bannerStoragePath = self::toStoragePathOrNull($dto->banner);

        if ($eloquentModel !== null && function_exists('media_public_url_for_model')) {
            $thumbnailUrl = media_public_url_for_model($eloquentModel, ['thumbnail', 'banner'], 'list');
            $heroUrl = media_public_url_for_model($eloquentModel, ['banner', 'thumbnail'], 'public');
            if ($thumbnailUrl !== null) $cardImagePath = $thumbnailUrl;
            if ($heroUrl !== null) $heroImagePath = $heroUrl;
        }

        if ($cardImagePath === self::fallbackCardImagePath() && $thumbnailStoragePath !== null) {
            $cardImagePath = $thumbnailStoragePath;
        }
        if ($heroImagePath === self::fallbackHeroImagePath()) {
            if ($bannerStoragePath !== null) {
                $heroImagePath = $bannerStoragePath;
            } elseif ($thumbnailStoragePath !== null) {
                $heroImagePath = $thumbnailStoragePath;
            }
        }

        if ($cardImagePath === self::fallbackCardImagePath() && !empty($eloquentModel?->featured_image_id) && function_exists('media_public_url')) {
            $cardImagePath = media_public_url($eloquentModel->featured_image_id, 'list');
        }
        if ($heroImagePath === self::fallbackHeroImagePath() && !empty($eloquentModel?->featured_image_id) && function_exists('media_public_url')) {
            $heroImagePath = media_public_url($eloquentModel->featured_image_id, 'public');
        }

        $locale = app()->getLocale() ?: 'fa';
        $categoryName = null;
        $categoryRouteParam = null;

        if (is_object($dto->category)) {
            $cat = $dto->category;
            $categoryRouteParam = $cat->slug ?? $cat->id ?? null;

            // ✅ جستجوی هوشمند نام دسته‌بندی
            $name = $cat->name ?? $cat->title ?? null;

            if (empty($name) && isset($cat->translations)) {
                $translations = collect($cat->translations);
                $tr = $translations->firstWhere('locale', $locale) ?? $translations->first();
                if ($tr) {
                    $name = $tr->name ?? $tr->title ?? null;
                }
            }

            if (!empty($name) && is_string($name)) {
                $categoryName = trim($name);
            }
        }

        $authorName = null;
        if (is_object($dto->author) && isset($dto->author->name) && is_string($dto->author->name)) {
            $authorName = $dto->author->name;
        }
        $authorId = $dto->authorId !== null && $dto->authorId !== '' ? $dto->authorId : null;

        $renderedBody = $renderBody
            ? app(\Studiobarg\Article\Application\Services\ArticleContentRenderer::class)
                ->render($dto->body, $dto->bodyDelta ?? null, $locale)
            : '';

        return new self(
            id: $dto->id,
            title: $dto->title ?? '',
            slug: $dto->slug ?? '',
            metaDescription: $dto->metaDescription ?? '',
            shortDescription: $dto->shortDescription ?: ($dto->excerpt ?? ''),
            body: $renderedBody,
            readingTime: $dto->readingTime,
            views: $dto->views,
            publishedAtIso: $publishedAtIso ?: '',
            publishedAtLabel: $publishedAtLabel,
            publishedAtJalali: $publishedAtJalali,
            publishedAtYear: $publishedAtYear,
            publishedAtMonth: $publishedAtMonth,
            cardImagePath: $cardImagePath,
            heroImagePath: $heroImagePath,
            categoryName: $categoryName,
            categoryRouteParam: $categoryRouteParam,
            authorName: $authorName,
            authorId: $authorId,
        );
    }

    private static function toStoragePathOrNull(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        $path = ltrim($value, '/');
        return str_starts_with($path, 'storage/') ? $path : ('storage/' . $path);
    }

    private static function fallbackCardImagePath(): string
    {
        return 'front/img/placeholder/article-placeholder.jpg';
    }

    private static function fallbackHeroImagePath(): string
    {
        return 'front/img/all-images/blog-img15.png';
    }

    public function hasSlug(): bool
    {
        return $this->slug !== '';
    }

    public function url(?string $locale = null): ?string
    {
        if (!$this->hasSlug()) {
            return null;
        }

        $locale = $locale ?? (app()->getLocale() ?: 'fa');
        // Stored slugs may be full paths ("en/articles/2026/11/slug"). Strip the
        // locale/articles prefix before route() so it is not duplicated.
        $articleParam = ArticleModel::toRouteSlug($this->slug, $locale) ?? $this->slug;

        try {
            if (!Route::has('articles.show')) {
                return null;
            }

            return route('articles.show', ['locale' => $locale, 'article' => $articleParam]);
        } catch (\Throwable) {
            return null;
        }
    }

    public function __get(string $name): mixed
    {
        if ($name === 'url' || $name === 'link') {
            return $this->url();
        }
        return null;
    }

    public function getUrlAttribute(): ?string
    {
        return $this->url();
    }
}
