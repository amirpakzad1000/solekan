<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Contracts;

/**
 * Interface for checking if translations exist for entities.
 * Used for hreflang generation and sitemap filtering.
 */
interface TranslationExistenceCheckerInterface
{
    /**
     * Check if a translation exists for the given entity and locale.
     *
     * @param string $entityId The entity ID (e.g., property ID, article ID)
     * @param string $entityType The entity type (e.g., 'property', 'article', 'page')
     * @param string $locale The locale to check (e.g., 'en', 'fa')
     * @return bool True if translation exists, false otherwise
     */
    public function hasTranslation(string $entityId, string $entityType, string $locale): bool;

    /**
     * Get the slug for a specific locale of an entity.
     *
     * @param string $entityId The entity ID
     * @param string $entityType The entity type
     * @param string $locale The locale
     * @return string|null The slug if translation exists, null otherwise
     */
    public function getSlugForLocale(string $entityId, string $entityType, string $locale): ?string;
}

