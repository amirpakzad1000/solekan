<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Queries;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;


final class EloquentContextCategoryQuery implements ContextCategoryQueryInterface
{
    public function getByContext(string $context, string $locale, int $limit = 100): Collection
    {
        $normalizedType = Context::fromString($context)->getValue();
        $fallback = (string) config('category.default_locale', 'fa');
        $limit = max(0, min((int) config('category.query_max_limit', 500), $limit));

        return DB::table('categories')
            ->where('categories.type', $normalizedType)
            ->where('categories.is_active', true)
            ->leftJoin('category_translations as ct', fn ($join) => $join
                ->on('ct.category_id', '=', 'categories.id')->where('ct.locale', '=', $locale))
            ->leftJoin('category_translations as ct_fallback', fn ($join) => $join
                ->on('ct_fallback.category_id', '=', 'categories.id')->where('ct_fallback.locale', '=', $fallback))
            ->select([
                'categories.id',
                DB::raw("COALESCE(NULLIF(ct.name, ''), NULLIF(ct_fallback.name, ''), categories.id) as title"),
            ])
            ->orderBy('title')->orderBy('categories.id')
            ->limit($limit)
            ->get();
    }
}
