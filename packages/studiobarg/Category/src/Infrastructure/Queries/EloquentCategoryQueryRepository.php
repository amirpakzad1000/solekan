<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheService;
use Studiobarg\Category\Infrastructure\EloquentCategory;

final readonly class EloquentCategoryQueryRepository implements CategoryQueryRepositoryInterface
{
    /** @var array<string, string> */
    private const SORTABLE_COLUMNS = [
        'name' => 'name',
        'type' => 'categories.type',
        'context' => 'categories.type',
        'is_active' => 'categories.is_active',
        'parent_id' => 'categories.parent_id',
        'created_at' => 'categories.created_at',
    ];

    public function __construct(
        private CategoryCacheService $cache,
        private CategorySlugPortInterface $slugPort,
        private CategorySeoPortInterface $seoPort,
    ) {}

    public function findAll(
        Context $context,
        string $locale,
        string $sortBy = 'name',
        string $sortDirection = 'asc',
    ): array {
        $column = self::SORTABLE_COLUMNS[$sortBy] ?? 'name';
        $direction = strtolower($sortDirection) === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'name' && $direction === 'asc') {
            return $this->cache->rememberAll(
                $context,
                $locale,
                fn (): array => $this->rows($this->queryByContext($context, $locale)
                    ->orderBy($column, $direction), $locale)
            );
        }

        return $this->rows($this->queryByContext($context, $locale)
            ->orderBy($column, $direction), $locale);
    }

    public function findRoots(Context $context, string $locale): array
    {
        return $this->cache->rememberRoots(
            $context,
            $locale,
            fn (): array => $this->rows($this->queryByContext($context, $locale)
                ->whereNull('categories.parent_id')->orderBy('name'), $locale)
        );
    }

    public function findChildren(string $parentId, string $locale): array
    {
        return $this->cache->rememberChildren(
            $parentId,
            $locale,
            fn (): array => $this->rows($this->baseQuery($locale)
                ->where('categories.parent_id', $parentId)->orderBy('name'), $locale)
        );
    }

    public function findForEdit(string $id): ?array
    {
        $category = EloquentCategory::query()->find($id);
        if ($category === null) {
            return null;
        }

        $translations = DB::table('category_translations')
            ->where('category_id', $id)
            ->get();

        $type = (string) ($category->type ?? Context::BLOG);

        $result = [
            'id' => (string) $category->id,
            'parent_id' => $category->parent_id !== null ? (string) $category->parent_id : null,
            'type' => $type,
            'context' => $type,
            'is_active' => (bool) $category->is_active,
            'name' => [],
            'description' => [],
            'slug' => $this->slugPort->getActiveSlugs($id),
        ];

        foreach ($translations as $translation) {
            $result['name'][$translation->locale] = $translation->name;
            $result['description'][$translation->locale] = $translation->description;
        }

        return $result;
    }

    public function findSeoData(string $id): array
    {
        return $this->seoPort->getSeoData($id);
    }

    public function getTree(Context $context, string $locale): array
    {
        return $this->cache->rememberTree(
            $context,
            $locale,
            function () use ($context, $locale): array {
                $items = $this->rows($this->queryByContext($context, $locale)
                    ->orderBy('categories.parent_id')->orderBy('name'), $locale);

                return $this->buildTree($items);
            }
        );
    }

    private function baseQuery(string $locale): Builder
    {
        $fallback = (string) config('category.default_locale', 'fa');
        return EloquentCategory::query()
            ->leftJoin('category_translations as ct', fn ($join) => $join
                ->on('categories.id', '=', 'ct.category_id')->where('ct.locale', '=', $locale))
            ->leftJoin('category_translations as ct_fallback', fn ($join) => $join
                ->on('categories.id', '=', 'ct_fallback.category_id')->where('ct_fallback.locale', '=', $fallback))
            ->select([
                'categories.id',
                'categories.parent_id',
                'categories.type',
                'categories.type as context',
                'categories.is_active',
                DB::raw("COALESCE(NULLIF(ct.name, ''), NULLIF(ct_fallback.name, ''), categories.id) as name"),
                DB::raw('COALESCE(ct.description, ct_fallback.description) as description'),
            ])
            ->withCount('children');
    }

    private function rows(Builder $query, string $locale): array
    {
        return $this->hydrateSlugs($query->toBase()->get()->map(static fn ($row) => (array) $row)->all(), $locale);
    }

    private function hydrateSlugs(array $rows, string $locale): array
    {
        $slugs = $this->slugPort->getActiveSlugsForCategories(array_column($rows, 'id'), $locale);
        foreach ($rows as &$row) {
            $row['slug'] = $slugs[$row['id']] ?? null;
        }
        unset($row);
        return $rows;
    }

    public function getBreadcrumb(string $categoryId, string $locale): array
    {
        return $this->cache->rememberBreadcrumb(
            $categoryId,
            $locale,
            function () use ($categoryId, $locale): array {
                $breadcrumb = [];
                $visited = [];
                $current = $this->findById($categoryId, $locale);

                while ($current !== null) {
                    $id = (string) ($current['id'] ?? '');
                    if ($id === '' || isset($visited[$id])) {
                        break;
                    }

                    $visited[$id] = true;
                    $breadcrumb[] = $current;

                    if (empty($current['parent_id'])) {
                        break;
                    }

                    $current = $this->findById((string) $current['parent_id'], $locale);
                }

                return array_reverse($breadcrumb);
            }
        );
    }

    public function paginate(string $locale, int $perPage = 20): array
    {
        $max = max(1, (int) config('category.query_max_limit', 500));
        $result = $this->baseQuery($locale)->orderBy('name')->toBase()
            ->paginate(max(1, min($max, $perPage)))->toArray();
        $result['data'] = $this->hydrateSlugs(array_map(static fn ($row) => (array) $row, $result['data']), $locale);
        return $result;
    }

    public function findById(string $id, string $locale): ?array
    {
        return $this->cache->rememberById(
            $id,
            $locale,
            fn (): ?array => $this->rows($this->baseQuery($locale)
                ->where('categories.id', $id), $locale)[0] ?? null
        );
    }

    private function queryByContext(Context $context, string $locale): Builder
    {
        return $this->baseQuery($locale)
            ->where('categories.type', $context->getValue());
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function buildTree(array $items): array
    {
        $map = array_column($items, null, 'id');
        $children = [];
        $roots = [];
        foreach ($map as $id => $row) {
            $parentId = $row['parent_id'] ?? null;
            if ($parentId !== null && $parentId !== $id && isset($map[$parentId])) {
                $children[$parentId][] = $id;
            } else {
                $roots[] = $id;
            }
        }

        $visited = [];
        $build = function (string $id) use (&$build, &$visited, $map, $children): array {
            $visited[$id] = true;
            $node = $map[$id];
            $node['children'] = [];
            foreach ($children[$id] ?? [] as $childId) {
                if (!isset($visited[$childId])) {
                    $node['children'][] = $build($childId);
                }
            }
            return $node;
        };

        $tree = [];
        // Historical cycles have no roots; show them once rather than recurse forever.
        foreach (array_merge($roots, array_keys($map)) as $id) {
            if (!isset($visited[$id])) {
                $tree[] = $build($id);
            }
        }
        return $tree;
    }
}
