<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Repositories;

use Studiobarg\Slug\Domain\Entities\SlugHistory;

interface SlugHistoryRepositoryInterface
{
    public function save(SlugHistory $history): SlugHistory;

    public function findByOldSlug(string $oldSlug, string $locale): ?SlugHistory;

    public function findByOldPath(string $oldPath): ?SlugHistory;

    /**
     * @return list<SlugHistory>
     */
    public function findAllBySlugId(string $slugId): array;
}
