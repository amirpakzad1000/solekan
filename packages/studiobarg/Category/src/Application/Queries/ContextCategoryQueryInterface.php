<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Queries;

/**
 * Read-only contract for fetching a flat list of active categories
 * filtered by context and locale.
 *
 * Lives in the Category module because it is Category data.
 * Both Article and Service modules depend on this interface,
 * never on EloquentCategory directly.
 *
 * OCP: adding a new locale requires zero changes here or in any consumer.
 * DIP: consumers depend on this abstraction, not on Eloquent or any ORM.
 */
interface ContextCategoryQueryInterface
{
    /**
     * Return active categories for the given context and locale,
     * ordered by translated name, capped at $limit.
     *
     * Returns a Collection of Eloquent model instances (or stdClass) so
     * consumers can access ->id and ->title via object syntax.
     *
     * @return \Illuminate\Support\Collection<int, object{id: string, title: string}>
     */
    public function getByContext(string $context, string $locale, int $limit = 100): \Illuminate\Support\Collection;
}
