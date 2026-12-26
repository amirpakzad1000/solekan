<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider;
use Studiobarg\RolePermission\Domain\Events\RoleCreated;
use Studiobarg\RolePermission\Domain\Events\RoleDeleted;
use Studiobarg\RolePermission\Domain\Events\RolePermissionsSynced;
use Studiobarg\RolePermission\Domain\Events\RoleUpdated;
use Studiobarg\RolePermission\Infrastructure\Listeners\InvalidateRoleCacheListener;

/**
 * Role Permission Event Service Provider
 * 
 * Registers synchronous event listeners for role and permission domain events.
 * Guarantees immediate cache invalidation and zero eventual consistency lag.
 */
final class RolePermissionEventServiceProvider extends EventServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        RolePermissionsSynced::class => [
            InvalidateRoleCacheListener::class,
        ],
        RoleCreated::class => [
            InvalidateRoleCacheListener::class,
        ],
        RoleUpdated::class => [
            InvalidateRoleCacheListener::class,
        ],
        RoleDeleted::class => [
            InvalidateRoleCacheListener::class,
        ],
    ];
}

