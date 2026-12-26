<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Ports;

interface TagSlugPortInterface
{
    /**
     * Return active slugs keyed by locale for the given tag ID.
     *
     * @return array<string, string>
     */
    public function getActiveSlugs(string $tagId): array;

    /**
     * Check whether a candidate slug is available (not used by another tag or entity).
     */
    public function isSlugAvailable(string $slug, string $locale, ?string $excludeTagId = null): bool;

    /**
     * Synchronize slugs for a tag across its translations.
     *
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncSlugs(string $tagId, array $translations): void;

    /**
     * Remove or deactivate all slugs associated with a deleted tag.
     */
    public function deleteSlugs(string $tagId): void;
}
