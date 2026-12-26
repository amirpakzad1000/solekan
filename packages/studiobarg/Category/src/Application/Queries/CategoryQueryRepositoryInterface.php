<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Queries;

use Studiobarg\Category\Domain\ValueObjects\Context;

interface CategoryQueryRepositoryInterface
{
    public function findById(string $id, string $locale): ?array;

    public function findForEdit(string $id): ?array;

    /**
     * @return array<string, array{meta_title: ?string, meta_description: ?string}>
     */
    public function findSeoData(string $id): array;

    public function findChildren(string $parentId, string $locale): array;

    public function findRoots(Context $context, string $locale): array;

    public function getTree(Context $context, string $locale): array;

    public function getBreadcrumb(string $categoryId, string $locale): array;

    public function paginate(string $locale, int $perPage = 20): array;

    public function findAll(
        Context $context,
        string $locale,
        string $sortBy = 'name',
        string $sortDirection = 'asc',
    ): array;
}
