<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Handlers;

use Studiobarg\Category\Application\Queries\FindCategoryBySlugQuery;
use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;

final class FindCategoryBySlugHandler
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly CategorySlugPortInterface $slugPort,
    ) {}

    public function handle(FindCategoryBySlugQuery $query): ?Category
    {
        $locale = $query->locale ?? app()->getLocale();
        $entityId = $this->slugPort->findCategoryIdBySlug($query->slug, $locale);

        if ($entityId === null) {
            return null;
        }

        $category = $this->categories->findById($entityId);
        if ($category === null || !$category->getContext()->equals($query->context)) {
            return null;
        }

        return $category;
    }
}
