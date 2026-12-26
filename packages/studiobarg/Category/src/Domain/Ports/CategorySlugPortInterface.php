<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Ports;

interface CategorySlugPortInterface
{
    /**
     * Return active slugs keyed by locale: ['fa' => '...', 'en' => '...'].
     *
     * @return array<string, string>
     */
    public function getActiveSlugs(string $categoryId): array;

    /** @param list<string> $categoryIds @return array<string, string> Slugs keyed by category ID. */
    public function getActiveSlugsForCategories(array $categoryIds, string $locale): array;

    /**
     * Resolve category id by slug and locale, or null when not found / unsupported.
     */
    public function findCategoryIdBySlug(string $slug, string $locale): ?string;

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncCreated(string $categoryId, array $translations): void;

    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, array<string, mixed>> $oldTranslations
     */
    public function syncUpdated(string $categoryId, array $translations, array $oldTranslations = []): void;

    public function deleteForCategory(string $categoryId): void;

    public function isAvailable(): bool;
}
