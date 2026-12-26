<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Services;

use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Ports\CategoryUsageReaderInterface;
use Studiobarg\Category\Domain\Services\CategoryBehaviorService;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class DefaultCategoryBehaviorService implements CategoryBehaviorService
{
    public function __construct(private ?CategoryUsageReaderInterface $usage = null) {}

    public function getValidationRules(Context $context): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            'description' => 'nullable|string|max:1000',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
            'parent_id' => 'nullable|string|max:64|exists:categories,id',
        ];
    }

    public function canDelete(Category $category): bool
    {
        return $category->canBeDeleted();
    }

    public function getRelatedItemsCount(Category $category): int
    {
        return $this->usage === null
            ? $category->getRelatedItemsCount()
            : ($this->usage->counts([$category->getId()])[$category->getId()] ?? 0);
    }

    public function getContextData(Category $category): array
    {
        return [
            'context' => $category->getContext()->getValue(),
            'type' => $category->getContext()->getValue(),
            'children_count' => $category->getChildrenCount(),
            'related_items_count' => $category->getRelatedItemsCount(),
        ];
    }
}
