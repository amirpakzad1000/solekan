<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\QueryHandlers;

use Studiobarg\Category\Application\Mappers\CategoryQueryMapper;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Application\Queries\GetAllCategoriesQuery;
use Studiobarg\Category\Domain\Ports\CategoryUsageReaderInterface;

final class GetAllCategoriesQueryHandler
{
    public function __construct(
        private readonly CategoryQueryRepositoryInterface $repository,
        private readonly CategoryQueryMapper $mapper,
        private readonly CategoryUsageReaderInterface $usage,
    ) {}

    public function handle(GetAllCategoriesQuery $query): array
    {
        $rows = $query->tree
            ? $this->repository->getTree($query->context, $query->locale)
            : $this->repository->findAll($query->context, $query->locale);
        $ids = [];
        $rows = $this->filterAndCollect($rows, $query->includeInactive, $ids);
        $counts = $this->usage->counts($ids);

        return $query->tree ? $this->mapper->mapTree($rows, $counts) : $this->mapper->mapCollection($rows, $counts);
    }

    private function filterAndCollect(array $rows, bool $includeInactive, array &$ids): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!$includeInactive && !$row['is_active']) {
                continue;
            }
            $ids[] = $row['id'];
            if (isset($row['children'])) {
                $row['children'] = $this->filterAndCollect($row['children'], $includeInactive, $ids);
            }
            $result[] = $row;
        }
        return $result;
    }
}
