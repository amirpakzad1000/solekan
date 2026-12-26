<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\ViewComposers;

use Illuminate\View\View;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;

/**
 * Provides $categories to article admin views (category select/filter).
 *
 * DIP : depends on ContextCategoryQueryInterface, never on EloquentCategory.
 * SRP : only assembles view-data; no query logic.
 * OCP : adding a new locale requires zero changes here.
 */
final class ArticleCategoryComposer
{
    public function __construct(
        private readonly ContextCategoryQueryInterface $categoryQuery,
    ) {}

    public function compose(View $view): void
    {
        $view->with(
            'categories',
            $this->categoryQuery->getByContext('Blog', app()->getLocale()),
        );
    }
}
