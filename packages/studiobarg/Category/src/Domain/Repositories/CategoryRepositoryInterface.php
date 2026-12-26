<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Repositories;

use Studiobarg\Category\Domain\Entities\Category;

interface CategoryRepositoryInterface
{
    public function findById(string $id): ?Category;

    public function exists(string $id): bool;

    public function countChildren(string $id): int;

    /**
     * Return all descendant category IDs of $id (BFS/cycle-safe).
     *
     * @return list<string>
     */
    public function getDescendantIds(string $id): array;

    /** Number of levels below the given category, excluding the category itself. */
    public function getDescendantDepth(string $id): int;

    public function save(Category $category): void;

    public function delete(Category $category): void;
}
