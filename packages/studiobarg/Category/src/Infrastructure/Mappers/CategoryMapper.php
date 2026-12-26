<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Mappers;

use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\EloquentCategory;

final class CategoryMapper
{
    public static function toDomain(EloquentCategory $eloquent): Category
    {
        $type = (string) ($eloquent->type ?? $eloquent->context ?? Context::BLOG);

        return Category::reconstitute(
            id: (string) $eloquent->id,
            context: Context::fromString($type),
            parentId: $eloquent->parent_id !== null ? (string) $eloquent->parent_id : null,
            isActive: (bool) $eloquent->is_active
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toEloquent(Category $category): array
    {
        return [
            'id' => $category->getId(),
            'parent_id' => $category->getParentId(),
            'is_active' => $category->isActive(),
            'type' => $category->getContext()->getValue(),
        ];
    }
}
