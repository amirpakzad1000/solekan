<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Repositories;

use Studiobarg\Slug\Domain\Entities\Slug;

interface SlugRepositoryInterface
{
    public function save(Slug $slug): Slug;

    public function findBySlug(string $slug, string $locale): ?Slug;

    public function findByPath(string $path): ?Slug;

    public function findByModel(string $modelType, string|int $modelId, string $locale): ?Slug;

    /**
     * @return list<Slug>
     */
    public function findAllByModel(string $modelType, string|int $modelId): array;

    public function existsBySlug(string $slug, string $locale, ?string $excludeId = null): bool;

    public function existsBySuffix(
        string $slugSuffix,
        string $modelType,
        string $locale,
        ?string $excludeModelId = null,
    ): bool;

    public function delete(string $id): void;
}
