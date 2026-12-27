<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Http\ViewComposers;

use Illuminate\View\View;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;

/**
 * Provides the `$categories` variable to portfolio admin views.
 *
 * SOLID Principles:
 * - SRP : Only assembles view-data; contains no business or query logic.
 * - DIP : Depends on ContextCategoryQueryInterface abstraction, never directly on Eloquent models.
 * - OCP : Locale-aware and extensible without modifying this composer.
 */
final class PortfolioCategoryComposer
{
    public function __construct(
        private readonly ContextCategoryQueryInterface $categoryQuery,
    ) {}

    public function compose(View $view): void
    {
        $view->with('categories', $this->categoryQuery->getByContext(
            context: 'portfolio',
            locale:  app()->getLocale(),
        ));
    }
}

