<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;

final class NullCategorySlugAdapter implements CategorySlugPortInterface
{
    public function getActiveSlugs(string $categoryId): array
    {
        return [];
    }

    public function getActiveSlugsForCategories(array $categoryIds, string $locale): array
    {
        return [];
    }

    public function findCategoryIdBySlug(string $slug, string $locale): ?string
    {
        return null;
    }

    public function syncCreated(string $categoryId, array $translations): void
    {
        // Standalone fallback: no-op when Slug package is absent.
    }

    public function syncUpdated(string $categoryId, array $translations, array $oldTranslations = []): void
    {
        // Standalone fallback: no-op when Slug package is absent.
    }

    public function deleteForCategory(string $categoryId): void
    {
        // Standalone fallback: no-op when Slug package is absent.
    }

    public function isAvailable(): bool
    {
        return false;
    }
}
