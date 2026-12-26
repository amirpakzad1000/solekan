<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\ViewModels;

final class CategoryViewModel
{
    public function __construct(
        public readonly string  $id,
        public readonly ?string $parentId,
        public readonly ?string $context,
        public readonly ?string $name,
        public readonly ?string $slug,
        public readonly ?string $description,
        public readonly bool    $isActive,
        public readonly array   $children,
        public readonly int     $childrenCount,
        public readonly int     $relatedItemsCount,
        public readonly bool    $canBeDeleted,
    ) {}
}
