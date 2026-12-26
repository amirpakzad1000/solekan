<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Repositories;

use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Category\Infrastructure\Mappers\CategoryMapper;

final class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function findById(string $id): ?Category
    {
        $eloquent = EloquentCategory::query()->find($id);

        return $eloquent
            ? CategoryMapper::toDomain($eloquent)
            : null;
    }

    public function exists(string $id): bool
    {
        return EloquentCategory::query()->where('id', $id)->exists();
    }

    public function countChildren(string $id): int
    {
        return EloquentCategory::query()->where('parent_id', $id)->count();
    }

    public function getDescendantIds(string $id): array
    {
        return $this->walkDescendants($id)['ids'];
    }

    public function getDescendantDepth(string $id): int
    {
        return $this->walkDescendants($id)['depth'];
    }

    /** @return array{ids: list<string>, depth: int} */
    private function walkDescendants(string $id): array
    {
        $descendants = [];
        $depth = 0;
        $visited = [$id => true];
        $frontier = [$id];

        while ($frontier !== []) {
            $childIds = EloquentCategory::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(static fn (mixed $value): string => (string) $value)
                ->all();

            $nextFrontier = [];
            foreach ($childIds as $childId) {
                if (isset($visited[$childId])) {
                    continue;
                }

                $visited[$childId] = true;
                $descendants[] = $childId;
                $nextFrontier[] = $childId;
            }

            $frontier = $nextFrontier;
            if ($frontier !== []) {
                ++$depth;
            }
        }

        return ['ids' => $descendants, 'depth' => $depth];
    }

    public function save(Category $category): void
    {
        $data = CategoryMapper::toEloquent($category);

        EloquentCategory::query()->updateOrCreate(
            ['id' => $data['id']],
            $data
        );
    }

    public function delete(Category $category): void
    {
        EloquentCategory::query()->where('id', $category->getId())->delete();
    }
}
