<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Studiobarg\RolePermission\Application\Commands\CreateRoleCommand;
use Studiobarg\RolePermission\Application\Commands\DeleteRoleCommand;
use Studiobarg\RolePermission\Application\Commands\SyncRolePermissionsCommand;
use Studiobarg\RolePermission\Application\Commands\UpdateRoleCommand;
use Studiobarg\RolePermission\Application\DTOs\CreateRoleDTO;
use Studiobarg\RolePermission\Application\DTOs\PermissionDTO;
use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Application\DTOs\UpdateRoleDTO;
use Studiobarg\RolePermission\Application\Handlers\CreateRoleHandler;
use Studiobarg\RolePermission\Application\Handlers\DeleteRoleHandler;
use Studiobarg\RolePermission\Application\Handlers\SyncRolePermissionsHandler;
use Studiobarg\RolePermission\Application\Handlers\UpdateRoleHandler;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNameAlreadyExistsException;
use Studiobarg\RolePermission\Domain\Exceptions\UnauthorizedException;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;

class DomainSecurityTest extends TestCase
{
    /** @test */
    public function role_name_enforces_strict_validation(): void
    {
        $roleName = RoleName::fromString('editor');
        $this->assertEquals('editor', $roleName->getValue());
        $this->assertEquals('editor', (string) $roleName);

        $roleNameWithSpaces = RoleName::fromString('content manager');
        $this->assertEquals('content manager', $roleNameWithSpaces->getValue());

        $this->expectException(InvalidArgumentException::class);
        RoleName::fromString('');
    }

    /** @test */
    public function role_name_rejects_newlines_and_injections(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RoleName::fromString("admin\ninjection");
    }

    /** @test */
    public function role_name_rejects_multiple_consecutive_spaces(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RoleName::fromString("super   admin");
    }

    /** @test */
    public function role_name_accurately_detects_super_admin_variations(): void
    {
        $this->assertTrue(RoleName::fromString('super admin')->isSuperAdmin());
        $this->assertTrue(RoleName::fromString('Super Admin')->isSuperAdmin());
        $this->assertTrue(RoleName::fromString('SUPER ADMIN')->isSuperAdmin());
        $this->assertTrue(RoleName::fromString('super_admin')->isSuperAdmin());
        $this->assertTrue(RoleName::fromString('super-admin')->isSuperAdmin());
        $this->assertTrue(RoleName::fromString('superadmin')->isSuperAdmin());

        $this->assertFalse(RoleName::fromString('editor')->isSuperAdmin());
        $this->assertFalse(RoleName::fromString('admin')->isSuperAdmin());
    }

    /** @test */
    public function guard_name_enforces_strict_validation(): void
    {
        $guard = GuardName::fromString('web');
        $this->assertEquals('web', $guard->getValue());
        $this->assertTrue($guard->isWeb());

        $apiGuard = GuardName::fromString('api');
        $this->assertTrue($apiGuard->isApi());

        $this->expectException(InvalidArgumentException::class);
        GuardName::fromString('invalid guard with spaces');
    }

    /** @test */
    public function permission_name_enforces_strict_validation_and_module_resolution(): void
    {
        $perm1 = PermissionName::fromString('articles.create');
        $this->assertEquals('articles', $perm1->getModule());

        $perm2 = PermissionName::fromString('manage users');
        $this->assertEquals('users', $perm2->getModule());

        $this->expectException(InvalidArgumentException::class);
        PermissionName::fromString("script<alert>1</alert>");
    }

    /** @test */
    public function role_dto_and_permission_dto_use_value_objects(): void
    {
        $role = Role::reconstitute(
            id: 'role-123',
            name: RoleName::fromString('content manager'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: ['articles.create', 'articles.edit']
        );

        $dto = RoleDTO::fromEntity($role);
        $this->assertInstanceOf(RoleName::class, $dto->name);
        $this->assertInstanceOf(GuardName::class, $dto->guardName);
        $this->assertEquals('content manager', $dto->name->getValue());
        $this->assertEquals('content manager', (string) $dto->name);
        $this->assertTrue($dto->hasPermissionTo('articles.create'));
        $this->assertFalse($dto->hasPermissionTo('non.existent'));

        $array = $dto->toArray();
        $this->assertEquals('content manager', $array['name']);
        $this->assertEquals('web', $array['guard_name']);

        $perm = Permission::reconstitute(
            id: 'perm-123',
            name: PermissionName::fromString('articles.create'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default()
        );

        $permDto = PermissionDTO::fromEntity($perm);
        $this->assertInstanceOf(PermissionName::class, $permDto->name);
        $this->assertInstanceOf(GuardName::class, $permDto->guardName);
        $this->assertEquals('articles.create', $permDto->name->getValue());
    }

    /** @test */
    public function create_role_handler_prevents_super_admin_privilege_escalation(): void
    {
        $repo = $this->createMock(RoleRepositoryInterface::class);
        $handler = new CreateRoleHandler($repo);

        $dto = CreateRoleDTO::fromArray([
            'name' => 'super admin',
            'guard_name' => 'web',
            'permissions' => [],
        ]);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Privilege Escalation Protection: You are not authorized to create the 'super admin' role.");

        $handler->handle(new CreateRoleCommand($dto, isSystemBypass: false));
    }

    /** @test */
    public function create_role_handler_allows_creation_when_system_bypass_is_granted(): void
    {
        $repo = $this->createMock(RoleRepositoryInterface::class);
        $savedRole = Role::reconstitute(
            id: 'seeded-id',
            name: RoleName::fromString('super admin'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: ['super admin']
        );

        $repo->method('nameExistsForContext')->willReturn(false);
        $repo->method('save')->willReturn($savedRole);
        $repo->method('findById')->willReturn($savedRole);

        $handler = new CreateRoleHandler($repo);
        $dto = CreateRoleDTO::fromArray([
            'name' => 'super admin',
            'guard_name' => 'web',
            'permissions' => ['super admin'],
        ]);

        $result = $handler->handle(new CreateRoleCommand($dto, isSystemBypass: true));
        $this->assertEquals('super admin', $result->name->getValue());
    }

    /** @test */
    public function update_role_handler_prevents_modifying_super_admin(): void
    {
        $repo = $this->createMock(RoleRepositoryInterface::class);
        $superAdminRole = Role::reconstitute(
            id: 'uuid-super-admin',
            name: RoleName::fromString('super admin'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: []
        );

        $repo->method('findById')->with('uuid-super-admin')->willReturn($superAdminRole);
        $handler = new UpdateRoleHandler($repo);

        $dto = UpdateRoleDTO::fromArray([
            'id' => 'uuid-super-admin',
            'name' => 'hacked admin',
            'guard_name' => 'web',
            'permissions' => [],
        ]);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Privilege Escalation Protection: You are not authorized to update the 'super admin' role.");

        $handler->handle(new UpdateRoleCommand($dto, isSystemBypass: false));
    }

    /** @test */
    public function update_role_handler_prevents_renaming_role_to_super_admin(): void
    {
        $repo = $this->createMock(RoleRepositoryInterface::class);
        $regularRole = Role::reconstitute(
            id: 'uuid-regular-role',
            name: RoleName::fromString('editor'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: []
        );

        $repo->method('findById')->with('uuid-regular-role')->willReturn($regularRole);
        $handler = new UpdateRoleHandler($repo);

        $dto = UpdateRoleDTO::fromArray([
            'id' => 'uuid-regular-role',
            'name' => 'Super Admin',
            'guard_name' => 'web',
            'permissions' => [],
        ]);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Privilege Escalation Protection: You are not authorized to update the 'editor' role.");

        $handler->handle(new UpdateRoleCommand($dto, isSystemBypass: false));
    }

    /** @test */
    public function delete_role_handler_prevents_deleting_super_admin(): void
    {
        $repo = $this->createMock(RoleRepositoryInterface::class);
        $superAdminRole = Role::reconstitute(
            id: 'uuid-super-admin',
            name: RoleName::fromString('super admin'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: []
        );

        $repo->method('findById')->with('uuid-super-admin')->willReturn($superAdminRole);
        $handler = new DeleteRoleHandler($repo);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Privilege Escalation Protection: You are not authorized to delete the 'super admin' role.");

        $handler->handle(new DeleteRoleCommand('uuid-super-admin', isSystemBypass: false));
    }

    /** @test */
    public function sync_permissions_handler_prevents_tampering_with_super_admin(): void
    {
        $repo = $this->createMock(RoleRepositoryInterface::class);
        $superAdminRole = Role::reconstitute(
            id: 'uuid-super-admin',
            name: RoleName::fromString('super admin'),
            guardName: GuardName::fromString('web'),
            context: AuthContext::default(),
            permissions: []
        );

        $repo->method('findById')->with('uuid-super-admin')->willReturn($superAdminRole);
        $handler = new SyncRolePermissionsHandler($repo);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Privilege Escalation Protection: You are not authorized to sync permissions on the 'super admin' role.");

        $handler->handle(new SyncRolePermissionsCommand('uuid-super-admin', ['some-permission'], isSystemBypass: false));
    }
}
