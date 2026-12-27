<?php

namespace Studiobarg\Service\Application\Services;

/**
 * @deprecated This interface is no longer needed. Relationship loading is handled
 *             internally by Query Handlers and the Repository layer.
 */
interface RelationshipLoaderInterface
{
    /**
     * @deprecated No longer needed in the new architecture.
     */
    public function loadRelationships(array $serviceIds): array;

    /**
     * @deprecated No longer needed in the new architecture.
     */
    public function getRelationshipsForService(string $serviceId): ?array;
}
