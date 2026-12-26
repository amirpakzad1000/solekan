<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Services;

/**
 * Generic Media Collection Cleanup Port/Service for owning modules.
 */
interface MediaCollectionCleanupInterface
{
    /**
     * Clear all listed Spatie media collections on a model with per-collection error isolation.
     *
     * @param array<int, string> $collections
     */
    public function clearCollections(object $model, array $collections): int;
}
