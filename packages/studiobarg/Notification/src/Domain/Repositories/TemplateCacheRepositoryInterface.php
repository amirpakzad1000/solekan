<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Repositories;

/**
 * TemplateCacheRepositoryInterface
 * 
 * Contract for cached notification template operations.
 * Decorates TemplateRepositoryInterface with cache invalidation primitives.
 */
interface TemplateCacheRepositoryInterface extends TemplateRepositoryInterface
{
    /**
     * Invalidate cached template entries, including aliases and lists.
     */
    public function invalidateTemplate(string $id, ?string $code = null): void;

    /**
     * Flush all cached template entries.
     */
    public function flushAll(): void;
}

