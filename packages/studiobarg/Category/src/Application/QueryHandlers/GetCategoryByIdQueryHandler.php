<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\QueryHandlers;

use Studiobarg\Category\Application\Queries\GetCategoryByIdQuery;
use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;

final class GetCategoryByIdQueryHandler
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository
    ) {
    }

    public function handle(GetCategoryByIdQuery $query): ?Category
    {
        return $this->repository->findById($query->id);
    }
}

