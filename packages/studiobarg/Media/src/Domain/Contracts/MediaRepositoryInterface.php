<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Contracts;

use Illuminate\Support\Collection;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Domain repository contract — persistence only.
 * Gallery queries live in the Application query layer, not here.
 */
interface MediaRepositoryInterface
{
    public function findById(string $id): ?MediaDTO;

    /**
     * @return Collection<int, MediaDTO>
     */
    public function findByModel(string $modelType, int $modelId, string $collection): Collection;

    public function save(MediaDTO $dto): void;

    public function delete(string $id): void;

    /**
     * Update a single field on the record without a full hydration cycle.
     */
    public function updateStatus(string $id, string $status): void;

    public function updateContentHash(string $id, string $hash): void;

    /**
     * Find an existing record that matches this content hash (deduplication).
     */
    public function findByContentHash(string $hash): ?MediaDTO;

    /**
     * Bulk delete by IDs.
     *
     * @param  string[]  $ids
     */
    public function bulkDelete(array $ids): int;

    /**
     * Detach media from their owning models without deleting the files.
     *
     * @param  string[]  $ids
     */
    public function detachBulk(array $ids): int;

    public function updateOrder(string $id, int $order): void;

    /**
     * Update multilingual SEO metadata (alt, caption/description) and optional name.
     *
     * @param  array<string, string>  $alt
     * @param  array<string, string>  $description
     */
    public function updateMetadata(string $id, array $alt, array $description, ?string $name = null): ?MediaDTO;
}
