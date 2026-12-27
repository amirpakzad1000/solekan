<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Repositories;

use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Interface FormCacheRepositoryInterface
 *
 * Defines the contract for high-performance cached form retrieval and surgical cache invalidation.
 */
interface FormCacheRepositoryInterface
{
    /**
     * Retrieve an active form by ID with all active fields, conditions, and translations heavily cached.
     */
    public function getById(string $id): ?EloquentForm;

    /**
     * Retrieve an active form by slug (handling hyphen/underscore variants)
     * with active fields, conditions, and translations heavily cached.
     */
    public function getBySlug(string $slug, ?string $locale = null): ?EloquentForm;

    /**
     * Surgically invalidate cache entries for a specific form.
     */
    public function invalidate(string $id, ?string $slug = null): void;

    /**
     * Invalidate all form-related caches.
     */
    public function flush(): void;
}

