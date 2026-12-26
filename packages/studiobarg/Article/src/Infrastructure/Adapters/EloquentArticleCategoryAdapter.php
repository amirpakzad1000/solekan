<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Article\Domain\Contracts\ArticleCategoryQueryInterface;

final class EloquentArticleCategoryAdapter implements ArticleCategoryQueryInterface
{
    private function getCategoryModelClass(): ?string
    {
        if (class_exists(\Studiobarg\Category\Infrastructure\EloquentCategory::class)) {
            return \Studiobarg\Category\Infrastructure\EloquentCategory::class;
        }

        return null;
    }

    public function findByIdOrSlug(string $slugOrId, ?string $locale = null): ?object
    {
        $class = $this->getCategoryModelClass();
        if ($class === null) {
            return null;
        }

        // 1. Find by direct ID if UUID
        if (\Illuminate\Support\Str::isUuid($slugOrId)) {
            $cat = $class::find($slugOrId);
            if ($cat) {
                return $cat;
            }
        }

        // 2. Direct slug column match
        if (Schema::hasColumn('categories', 'slug')) {
            $cat = $class::where('slug', $slugOrId)->first();
            if ($cat) {
                return $cat;
            }
        }

        // 3. Central slugs table lookup
        if (Schema::hasTable('slugs')) {
            $catId = DB::table('slugs')
                ->whereIn('model_type', ['category', 'Category', $class])
                ->where('slug', $slugOrId)
                ->value('model_id');

            if ($catId) {
                return $class::find($catId);
            }
        }

        return null;
    }

    public function getCategoriesWithArticleCount(?string $locale = null): iterable
    {
        $class = $this->getCategoryModelClass();
        if ($class === null) {
            return new Collection();
        }

        try {
            return $class::query()->withCount('articles')->get();
        } catch (\Throwable) {
            return new Collection();
        }
    }

    public function getCategoriesForSelect(): array
    {
        $class = $this->getCategoryModelClass();
        if ($class === null) {
            return [];
        }

        try {
            return $class::query()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
