<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Services;

use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\ValueObjects\Context;

interface CategoryBehaviorService
{
    /**
     * Get behavior-specific validation rules for category
     */
    public function getValidationRules(Context $context): array;

    /**
     * Check if category can be deleted based on context-specific rules
     */
    public function canDelete(Category $category): bool;

    /**
     * Get related items count for category
     */
    public function getRelatedItemsCount(Category $category): int;

    /**
     * Get context-specific category data
     */
    public function getContextData(Category $category): array;
}

