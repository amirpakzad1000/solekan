<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Repositories;

use Studiobarg\Article\Application\Repositories\SidebarCategoryRepositoryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;

/**
 * @deprecated Consumers should depend on ContextCategoryQueryInterface instead.
 */
final class EloquentSidebarCategoryRepository implements SidebarCategoryRepositoryInterface
{
    public function __construct(private readonly \Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface $categories) {}

    public function findForSidebar(string $locale, int $limit = 10): array
    {
        return $this->categories->getByContext(Context::BLOG, $locale, $limit)
            ->map(static fn ($row): array => ['id' => $row->id, 'title' => $row->title, 'slug' => null])
            ->all();
    }
}
