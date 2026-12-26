<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Services;

use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Exceptions\CategoryHierarchyException;
use Studiobarg\Category\Domain\Exceptions\CycleDetectedException;
use Studiobarg\Category\Domain\Ports\CategoryUsageReaderInterface;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;

final readonly class CategoryHierarchyGuard
{
    public function __construct(
        private CategoryRepositoryInterface $repository,
        private CategoryUsageReaderInterface $usage,
    ) {}

    public function assertPlacement(Context $context, ?string $parentId, int $maxDepth, ?Category $category = null): void
    {
        $depth = 1;
        $visited = $category === null ? [] : [$category->getId() => true];

        while ($parentId !== null) {
            if (isset($visited[$parentId])) {
                throw CycleDetectedException::descendantAsParent($category?->getId() ?? $parentId, $parentId);
            }
            $visited[$parentId] = true;
            $parent = $this->repository->findById($parentId);
            if ($parent === null) {
                throw new CategoryHierarchyException('parent_exists');
            }
            if (!$parent->getContext()->equals($context)) {
                throw new CategoryHierarchyException('parent_context');
            }
            if (++$depth > $maxDepth) {
                throw new CategoryHierarchyException('max_depth');
            }
            $parentId = $parent->getParentId();
        }

        if ($category !== null) {
            if (!$category->getContext()->equals($context)
                && ($this->repository->countChildren($category->getId()) > 0
                    || ($this->usage->counts([$category->getId()])[$category->getId()] ?? 0) > 0)) {
                throw new CategoryHierarchyException('context_in_use');
            }

            if ($depth + $this->repository->getDescendantDepth($category->getId()) > $maxDepth) {
                throw new CategoryHierarchyException('max_depth');
            }
        }
    }
}
