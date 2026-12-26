<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Interfaces;

use Studiobarg\Media\Domain\Entities\Media;

/**
 * Media Repository Interface
 * 
 * Domain interface for media persistence operations
 */
interface MediaRepositoryInterface
{
    /**
     * Find media by ID
     */
    public function findById(string $id): ?Media;

    /**
     * Find all media files
     * 
     * @return Media[]
     */
    public function findAll(): array;

    /**
     * Find media by collection
     * 
     * @return Media[]
     */
    public function findByCollection(string $collection): array;

    /**
     * Find media by model
     * 
     * @return Media[]
     */
    public function findByModel(string $modelType, string $modelId, ?string $collection = null): array;

    /**
     * Save media entity
     */
    public function save(Media $media): Media;

    /**
     * Delete media entity
     */
    public function delete(Media $media): bool;

    /**
     * Delete media by ID
     */
    public function deleteById(string $id): bool;

    /**
     * Update media order
     */
    public function updateOrder(string $id, int $order): void;

    /**
     * Bulk delete media
     *
     * @param string[] $ids
     * @return int Number of deleted items
     */
    public function bulkDelete(array $ids): int;

    /**
     * Detach media from their models (set model_type and model_id to null).
     * File and record are kept; media becomes orphan.
     *
     * @param string[] $ids
     * @return int Number of detached items
     */
    public function detachBulk(array $ids): int;

    /**
     * Paginate media files
     */
    public function paginate(int $perPage = 20, ?string $collection = null, ?string $type = null, ?string $search = null): array;

    /**
     * List media for admin gallery with filters (model_type, collection_name, date range, search, orphan).
     * Search covers file_name and custom_properties.alt, custom_properties.description.
     *
     * @return array{data: array, pagination: array}
     */
    public function listForGallery(
        int $perPage = 24,
        ?string $modelType = null,
        ?string $collectionName = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $search = null,
        bool $orphanOnly = false,
        ?string $mimeType = null
    ): array;
}

