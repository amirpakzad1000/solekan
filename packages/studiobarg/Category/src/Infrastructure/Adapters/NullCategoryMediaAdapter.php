<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Studiobarg\Category\Domain\Ports\CategoryMediaPortInterface;

final class NullCategoryMediaAdapter implements CategoryMediaPortInterface
{
    public function getMediaForCategory(string $categoryId): array
    {
        return [];
    }

    public function deleteForCategory(string $categoryId): void
    {
        // Standalone fallback: no-op when Media package is absent.
    }
}
