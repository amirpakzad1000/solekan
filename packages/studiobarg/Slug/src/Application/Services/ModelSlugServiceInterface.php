<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Services;

use Studiobarg\Slug\Domain\SlugContext;

/**
 * Application service for generating unique slugs for models.
 * Uses pattern builder + slug generator; callable for existence check keeps Domain free of persistence.
 */
interface ModelSlugServiceInterface
{
    /**
     * Generate a unique slug for the given context.
     *
     * @param callable(string, ?string): bool $existsFn (candidateSlug, ignoreId) => true if slug already exists
     * @return string Unique slug (with numeric suffix if needed)
     */
    public function generateUniqueSlug(SlugContext $context, callable $existsFn, ?string $ignoreId = null): string;
}
