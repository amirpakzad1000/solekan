<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Http\ViewComposers;

use Illuminate\View\View;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;

/**
 * Provides the `$categories` variable to service admin and frontend views.
 *
 * SRP : only assembles view-data; no query logic.
 * DIP : depends on ContextCategoryQueryInterface, never on EloquentCategory.
 * OCP : adding a new locale requires zero changes to this class.
 */
final class ServiceCategoryComposer
{
    public function __construct(
        private readonly ContextCategoryQueryInterface $categoryQuery,
    ) {}

    public function compose(View $view): void
    {
        $view->with('categories', $this->categoryQuery->getByContext(
            context: 'Service',
            locale:  app()->getLocale(),
        ));
    }
}
