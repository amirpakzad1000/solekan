<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Page\Domain\Entities\Page;
use Studiobarg\Page\Domain\Repositories\PageRepositoryInterface;
use Studiobarg\Page\Domain\ValueObjects\PageSlug;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Maps\PageMap;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\PageTranslationModel;

/**
 * Eloquent Page Repository
 *
 * Implementation of PageRepositoryInterface using Eloquent ORM.
 */
class EloquentPageRepository implements PageRepositoryInterface
{
    public function findById(string $id): ?Page
    {
        $model = EloquentPage::with('slugs')->find($id);
        
        if (!$model) {
            return null;
        }

        return PageMap::toDomain($model);
    }

    public function findBySlug(PageSlug $slug): ?Page
    {
        $model = EloquentPage::whereHas('slugs', function ($q) use ($slug) {
                $q->where('slug', $slug->toString());
            })
            ->with('slugs')
            ->first();
        
        if (!$model) {
            return null;
        }

        return PageMap::toDomain($model);
    }

    public function findAll(): array
    {
        return EloquentPage::with('slugs')->get()
            ->map(fn($model) => PageMap::toDomain($model))
            ->toArray();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = EloquentPage::with('slugs')->latest()->paginate($perPage);
        
        // Transform items to entities
        $items = $paginator->getCollection()->map(fn($model) => PageMap::toDomain($model));
        $paginator->setCollection($items);
        
        return $paginator;
    }

    public function save(Page $page): Page
    {
        $model = $page->getId() 
            ? EloquentPage::find($page->getId())
            : null;

        $model = PageMap::toModel($page, $model);
        $model->save();

        if (class_exists(\Studiobarg\Slug\Infrastructure\Models\SlugModel::class)) {
            $locale = app()->getLocale() ?: config('app.locale', 'fa');
            \Studiobarg\Slug\Infrastructure\Models\SlugModel::updateOrCreate(
                [
                    'model_type' => 'page',
                    'model_id'   => (string) $model->id,
                    'locale'     => $locale,
                ],
                [
                    'slug'   => $page->getSlug()->toString(),
                    'status' => 'active',
                ]
            );
        }

        return PageMap::toDomain($model->fresh('slugs'));
    }

    public function delete(Page $page): bool
    {
        if (!$page->getId()) {
            return false;
        }

        $model = EloquentPage::find($page->getId());
        if (!$model) {
            return false;
        }

        return $model->delete();
    }

    public function existsBySlug(PageSlug $slug, ?string $excludeId = null): bool
    {
        $query = EloquentPage::whereHas('slugs', function ($q) use ($slug) {
            $q->where('slug', $slug->toString());
        });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function findBySlugAndLocale(PageSlug $slug, string $locale): ?Page
    {
        $page = EloquentPage::whereHas('slugs', function ($q) use ($slug, $locale) {
                $q->where('slug', $slug->toString())
                  ->where(function ($sq) use ($locale) {
                      $sq->where('locale', $locale)
                         ->orWhereNull('locale');
                  });
            })
            ->with([
                'slugs',
                'translations' => fn ($q) => $q->where('locale', $locale),
            ])
            ->first();

        // Fallback to any locale matching the slug if not found for the requested locale
        if (!$page) {
            $page = EloquentPage::whereHas('slugs', function ($q) use ($slug) {
                    $q->where('slug', $slug->toString());
                })
                ->with([
                    'slugs',
                    'translations' => fn ($q) => $q->where('locale', $locale),
                ])
                ->first();
        }

        if (!$page) {
            return null;
        }

        $translation = $page->translations->first();

        return PageMap::toDomainWithTranslation($page, $translation);
    }

    public function hasTranslation(string $pageId, string $locale): bool
    {
        return PageTranslationModel::where('page_id', $pageId)->where('locale', $locale)->exists();
    }
}
