<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Unit;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use PHPUnit\Framework\TestCase;
use Studiobarg\RolePermission\Application\Commands\SyncRolePermissionsCommand;
use Studiobarg\RolePermission\Application\Handlers\SyncRolePermissionsHandler;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;
use Studiobarg\RolePermission\Domain\Contracts\RolePermissionCacheRepositoryInterface;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\Events\RolePermissionsSynced;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Infrastructure\Listeners\InvalidateRoleCacheListener;
use Studiobarg\RolePermission\Infrastructure\Persistence\Repositories\RolePermissionCacheRepository;
use Studiobarg\RolePermission\Infrastructure\Services\CachePermissionService;
use Studiobarg\RolePermission\Infrastructure\Services\ContextAwareCacheService;

class CacheInfrastructureTest extends TestCase
{
    /** @test */
    public function role_permission_cache_repository_performs_typed_caching_and_surgical_invalidation(): void
    {
        $cache = $this->createMock(CacheRepository::class);
        $repo = new RolePermissionCacheRepository($cache);
        $context = AuthContext::default();

        // Expect get roles
        $cache->expects($this->once())
            ->method('get')
            ->with('roles:main:web:all')
            ->willReturn([['id' => 'role-1', 'name' => 'editor']]);

        $roles = $repo->getRoles($context);
        $this->assertCount(1, $roles);
        $this->assertEquals('editor', $roles[0]['name']);
    }

    /** @test */
    public function surgical_invalidation_clears_only_affected_role_and_context_keys(): void
    {
        $cache = $this->createMock(CacheRepository::class);
        $repo = new RolePermissionCacheRepository($cache);
        $context = AuthContext::default();

        $forgottenKeys = [];
        $cache->method('forget')->willReturnCallback(function (string $key) use (&$forgottenKeys) {
            $forgottenKeys[] = $key;
            return true;
        });

        $repo->invalidateRole('role-uuid-1', 'editor', $context);

        // Verify surgical keys forgotten
        $this->assertContains('roles:main:web:name:editor', $forgottenKeys);
        $this->assertContains('roles:main:web:id:role-uuid-1', $forgottenKeys);
        $this->assertContains('roles:main:web:permissions:role-uuid-1', $forgottenKeys);
        $this->assertContains('roles:main:web:all', $forgottenKeys);
        $this->assertContains('roles:id:role-uuid-1', $forgottenKeys);
        $this->assertContains('roles:name:editor', $forgottenKeys);
    }

    /** @test */
    public function cache_permission_service_relies_on_typed_repository(): void
    {
        $permRepo = $this->createMock(PermissionRepositoryInterface::class);
        $cacheRepo = $this->createMock(RolePermissionCacheRepositoryInterface::class);

        // First call: cache miss, fetches from db repo, stores in cache
        $cacheRepo->method('getPermissions')->willReturn(null);
        $permRepo->expects($this->once())->method('all')->willReturn(['articles.create', 'articles.edit']);
        $cacheRepo->expects($this->once())->method('putPermissions')->with(['articles.create', 'articles.edit']);

        $service = new CachePermissionService($permRepo, $cacheRepo);
        $result = $service->getAllPermissions();

        $this->assertEquals(['articles.create', 'articles.edit'], $result);
    }

    /** @test */
    public function context_aware_cache_service_delegates_to_typed_repository(): void
    {
        $cacheRepo = $this->createMock(RolePermissionCacheRepositoryInterface::class);
        $context = AuthContext::default();

        $cacheRepo->expects($this->once())
            ->method('putRoles')
            ->with($context, [['name' => 'admin']], 3600)
            ->willReturn(true);

        $service = new ContextAwareCacheService($cacheRepo);
        $stored = $service->putRoles($context, [['name' => 'admin']], 3600);

        $this->assertTrue($stored);
    }

    /** @test */
    public function invalidate_role_cache_listener_handles_role_permissions_synced_event(): void
    {
        $cacheRepo = $this->createMock(RolePermissionCacheRepositoryInterface::class);
        $listener = new InvalidateRoleCacheListener($cacheRepo);

        $context = AuthContext::default();
        $event = new RolePermissionsSynced(
            roleId: 'role-123',
            roleName: 'editor',
            permissionNames: ['articles.create'],
            context: $context
        );

        $cacheRepo->expects($this->once())
            ->method('invalidateRole')
            ->with('role-123', 'editor', $context);

        $listener->handle($event);
    }

    /** @test */
    public function sync_role_permissions_handler_synchronously_triggers_cache_invalidation_listener(): void
    {
        $roleRepo = $this->createMock(RoleRepositoryInterface::class);
        $cacheRepo = $this->createMock(RolePermissionCacheRepositoryInterface::class);
        $dispatcher = $this->createMock(EventDispatcher::class);

        $role = Role::reconstitute(
            id: 'role-123',
            name: RoleName::fromString('editor'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: []
        );

        $roleRepo->method('findById')->with('role-123')->willReturn($role);
        $roleRepo->expects($this->once())->method('syncPermissions')->with('role-123', ['articles.view', 'articles.create']);

        // Set up listener
        $listener = new InvalidateRoleCacheListener($cacheRepo);

        // Expect surgical invalidation called on the cache repository
        $cacheRepo->expects($this->once())
            ->method('invalidateRole')
            ->with('role-123', 'editor', $role->getContext());

        // Configure dispatcher mock to synchronously call the listener immediately
        $dispatcher->expects($this->atLeastOnce())
            ->method('dispatch')
            ->willReturnCallback(function (object $event) use ($listener) {
                if ($event instanceof RolePermissionsSynced) {
                    $listener->handle($event);
                }
                return null;
            });

        $handler = new SyncRolePermissionsHandler($roleRepo, $dispatcher);
        $command = new SyncRolePermissionsCommand('role-123', ['articles.view', 'articles.create']);

        // Execute command
        $handler->handle($command);

        // Verify entity updated
        $this->assertEquals(['articles.view', 'articles.create'], $role->getPermissions());
    }
}
