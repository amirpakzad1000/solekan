<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;
use Studiobarg\RolePermission\Infrastructure\Services\ContextAwareCacheService;

/**
 * Context-Aware Roles Feature Tests
 * 
 * Tests the context-aware functionality of the RolePermission module.
 * Ensures proper isolation between different contexts (main vs admin).
 */
class ContextAwareRolesTest extends TestCase
{
    use RefreshDatabase;

    private RoleRepositoryInterface $roleRepository;
    private ContextResolver $contextResolver;
    private ContextAwareCacheService $cacheService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->roleRepository = app(RoleRepositoryInterface::class);
        $this->contextResolver = app(ContextResolver::class);
        $this->cacheService = app(ContextAwareCacheService::class);
    }

    /** @test */
    public function it_can_create_auth_context_with_default_values()
    {
        $context = AuthContext::default();
        
        $this->assertEquals('main', $context->getType());
        $this->assertEquals('web', $context->getGuardName());
        $this->assertTrue($context->isMain());
        $this->assertFalse($context->isAdmin());
    }

    /** @test */
    public function it_can_create_context_from_guard()
    {
        $context = AuthContext::fromGuard('api');
        
        $this->assertEquals('main', $context->getType());
        $this->assertEquals('api', $context->getGuardName());
        $this->assertEquals('main:api', $context->getKey());
    }

    /** @test */
    public function it_can_create_context_from_request_data()
    {
        $context = AuthContext::fromRequest('web', 'example.com', AuthContext::TYPE_ADMIN);
        
        $this->assertEquals('admin', $context->getType());
        $this->assertEquals('web', $context->getGuardName());
        $this->assertEquals('example.com', $context->getDomain());
        $this->assertTrue($context->isAdmin());
    }

    /** @test */
    public function it_generates_unique_context_keys()
    {
        $mainContext = AuthContext::default();
        $adminContext = AuthContext::create('admin', 'web');
        
        $this->assertEquals('main:web', $mainContext->getKey());
        $this->assertEquals('admin:web', $adminContext->getKey());
        
        $this->assertNotEquals($mainContext->getKey(), $adminContext->getKey());
    }

    /** @test */
    public function it_can_create_role_with_context()
    {
        $context = AuthContext::create('admin', 'web');
        
        $role = Role::create(
            name: RoleName::fromString('test-role'),
            guardName: GuardName::fromString('web'),
            permissions: [],
            context: $context
        );
        
        $this->assertNotNull($role->getContext());
        $this->assertTrue($role->getContext()->isAdmin());
        $this->assertEquals('web', $role->getContext()->getGuardName());
    }

    /** @test */
    public function it_stores_and_retrieves_roles_by_context()
    {
        // Create roles in different contexts
        $mainContext = AuthContext::default();
        $adminContext = AuthContext::create('admin', 'web');
        
        $mainRole = Role::create(
            name: RoleName::fromString('main-role'),
            guardName: GuardName::fromString('web'),
            permissions: [],
            context: $mainContext
        );
        
        $adminRole = Role::create(
            name: RoleName::fromString('admin-role'),
            guardName: GuardName::fromString('web'),
            permissions: [],
            context: $adminContext
        );
        
        $this->roleRepository->save($mainRole);
        $this->roleRepository->save($adminRole);
        
        // Retrieve roles by context
        $mainRoles = $this->roleRepository->allForContext($mainContext);
        $adminRoles = $this->roleRepository->allForContext($adminContext);
        
        // Main context should have main-role
        $mainRoleNames = array_map(fn($r) => $r->getNameValue(), $mainRoles);
        $this->assertContains('main-role', $mainRoleNames);
        
        // Admin context should have admin-role
        $adminRoleNames = array_map(fn($r) => $r->getNameValue(), $adminRoles);
        $this->assertContains('admin-role', $adminRoleNames);
    }

    /** @test */
    public function it_isolates_roles_between_guards_not_request_paths()
    {
        $mainContext = AuthContext::default();
        $adminContext = AuthContext::create('admin', 'web');
        
        $mainRole = Role::create(
            name: RoleName::fromString('admin-user'),
            guardName: GuardName::fromString('web'),
            permissions: ['manage-users'],
            context: $mainContext
        );
        
        $this->roleRepository->save($mainRole);
        
        // Try to find the role in admin context
        $foundRole = $this->roleRepository->findByNameForContext('admin-user', $adminContext);
        
        // Same guard shares roles across front and admin; another guard is isolated.
        $this->assertNotNull($foundRole);
        $this->assertNull($this->roleRepository->findByNameForContext('admin-user', AuthContext::fromGuard('api')));
    }

    /** @test */
    public function it_caches_roles_per_context()
    {
        $mainContext = AuthContext::default();
        $adminContext = AuthContext::create('admin', 'web');
        
        $mainRoles = [
            ['id' => '1', 'name' => 'main-role-item'],
        ];
        
        $adminRoles = [
            ['id' => '2', 'name' => 'admin-role-item'],
        ];
        
        // Cache roles for different contexts
        $this->cacheService->putRoles($mainContext, $mainRoles);
        $this->cacheService->putRoles($adminContext, $adminRoles);
        
        // Retrieve from cache
        $cachedMainRoles = $this->cacheService->getRoles($mainContext);
        $cachedAdminRoles = $this->cacheService->getRoles($adminContext);
        
        $this->assertEquals($mainRoles, $cachedMainRoles);
        $this->assertEquals($adminRoles, $cachedAdminRoles);
        $this->assertNotEquals($cachedMainRoles, $cachedAdminRoles);
    }

    /** @test */
    public function it_invalidates_cache_per_context()
    {
        $mainContext = AuthContext::default();
        $adminContext = AuthContext::create('admin', 'web');
        
        $mainRoles = [['id' => '1', 'name' => 'main-role-item']];
        $adminRoles = [['id' => '2', 'name' => 'admin-role-item']];
        
        $this->cacheService->putRoles($mainContext, $mainRoles);
        $this->cacheService->putRoles($adminContext, $adminRoles);
        
        // Invalidate only main context
        $this->cacheService->forgetRoles($mainContext);
        
        // Main context cache should be gone
        $this->assertNull($this->cacheService->getRoles($mainContext));
        
        // Admin context cache should still exist
        $this->assertEquals($adminRoles, $this->cacheService->getRoles($adminContext));
    }

    /** @test */
    public function it_checks_role_name_existence_per_context()
    {
        $mainContext = AuthContext::default();
        $adminContext = AuthContext::create('admin', 'web');
        
        $mainRole = Role::create(
            name: RoleName::fromString('editor'),
            guardName: GuardName::fromString('web'),
            permissions: [],
            context: $mainContext
        );
        
        $this->roleRepository->save($mainRole);
        
        // Check existence in main context
        $existsInMain = $this->roleRepository->nameExistsForContext('editor', $mainContext);
        $this->assertTrue($existsInMain);
        
        // Check existence in admin context
        $existsInAdmin = $this->roleRepository->nameExistsForContext('editor', $adminContext);
        $this->assertFalse($existsInAdmin);
    }

    /** @test */
    public function it_maintains_backward_compatibility()
    {
        // Old method calls should still work
        $role = Role::create(
            name: RoleName::fromString('legacy-role'),
            guardName: GuardName::fromString('web'),
            permissions: []
            // No context provided - should use default
        );
        
        $this->roleRepository->save($role);
        
        // Old repository methods should work
        $foundRole = $this->roleRepository->findByName('legacy-role', 'web');
        $this->assertNotNull($foundRole);
        $this->assertEquals('legacy-role', $foundRole->getNameValue());
        
        // Context should default to main
        $this->assertTrue($foundRole->getContext()->isMain());
    }

    /** @test */
    public function context_resolver_detects_admin_route()
    {
        $request = \Illuminate\Http\Request::create('https://example.com/admin/roles');
        
        $context = $this->contextResolver->resolveFromRequest($request);
        
        $this->assertEquals('admin', $context->getType());
        $this->assertTrue($context->isAdmin());
    }

    /** @test */
    public function context_resolver_defaults_to_main_for_regular_domain()
    {
        $request = \Illuminate\Http\Request::create('https://example.com/test');
        
        $context = $this->contextResolver->resolveFromRequest($request);
        
        $this->assertEquals('main', $context->getType());
        $this->assertTrue($context->isMain());
    }
}
