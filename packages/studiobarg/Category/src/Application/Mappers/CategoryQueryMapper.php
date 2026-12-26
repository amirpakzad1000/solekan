<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Mappers;

use Studiobarg\Category\Application\ViewModels\CategoryViewModel;

final class CategoryQueryMapper
{
    public function map(array $row, array $counts = []): CategoryViewModel
    {
        $children = [];
        $childrenCount = (int)($row['children_count'] ?? 0);
        $relatedItemsCount = (int)($counts[$row['id']] ?? $row['related_items_count'] ?? 0);

        return new CategoryViewModel(
            id: $row['id'],
            parentId: $row['parent_id'] ?? null,
            context: $row['context'] ?? null,
            name: $row['name'] ?? null,
            slug: $row['slug'] ?? null,
            description: $row['description'] ?? null,
            isActive: (bool)($row['is_active'] ?? true),
            children: $children,
            childrenCount: $childrenCount,
            relatedItemsCount: $relatedItemsCount,
            canBeDeleted: $childrenCount === 0 && $relatedItemsCount === 0,
        );
    }

    public function mapCollection(array $rows, array $counts = []): array
    {
        return array_map(fn ($row) => $this->map($row, $counts), $rows);
    }

    public function mapTree(array $nodes, array $counts = []): array
    {
        $result = [];

        foreach ($nodes as $node) {

            $children = !empty($node['children'])
                ? $this->mapTree($node['children'], $counts)
                : [];

            $childrenCount = (int) ($node['children_count'] ?? count($children));
            $relatedItemsCount = (int)($counts[$node['id']] ?? $node['related_items_count'] ?? 0);

            $result[] = new CategoryViewModel(
                id: $node['id'],
                parentId: $node['parent_id'] ?? null,
                context: $node['context'] ?? null,
                name: $node['name'] ?? null,
                slug: $node['slug'] ?? null,
                description: $node['description'] ?? null,
                isActive: (bool)($node['is_active'] ?? true),
                children: $children,
                childrenCount: $childrenCount,
                relatedItemsCount: $relatedItemsCount,
                canBeDeleted: $childrenCount === 0 && $relatedItemsCount === 0,
            );
        }

        return $result;
    }
}
