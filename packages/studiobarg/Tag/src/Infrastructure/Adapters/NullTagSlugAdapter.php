<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugGridPortInterface;

final class NullTagSlugAdapter implements TagSlugPortInterface, TagSlugGridPortInterface
{
    /**
     * @return array<string, string>
     */
    public function getForLocale(array $tagIds, string $locale): array
    {
        return [];
    }

    public function getActiveSlugs(string $tagId): array
    {
        return [];
    }

    public function isSlugAvailable(string $slug, string $locale, ?string $excludeTagId = null): bool
    {
        return true;
    }

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncSlugs(string $tagId, array $translations): void
    {
        // No-op when Slug module is not installed.
    }

    public function deleteSlugs(string $tagId): void
    {
        // No-op when Slug module is not installed.
    }
}
