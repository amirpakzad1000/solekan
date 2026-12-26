<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;

final class NullCategorySeoAdapter implements CategorySeoPortInterface
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function getSeoData(string $categoryId): array
    {
        return [];
    }

    public function syncCreated(string $categoryId, array $translations): void
    {
        // Standalone fallback: no-op when Seo package is absent.
    }

    public function syncUpdated(string $categoryId, array $translations): void
    {
        // Standalone fallback: no-op when Seo package is absent.
    }

    public function deleteForCategory(string $categoryId): void
    {
        // Standalone fallback: no-op when Seo package is absent.
    }
}
