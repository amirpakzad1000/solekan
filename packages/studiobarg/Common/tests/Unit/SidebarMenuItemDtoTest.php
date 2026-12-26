<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Unit;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;
use Tests\TestCase;

final class SidebarMenuItemDtoTest extends TestCase
{
    public function test_children_detection_and_retrieval(): void
    {
        $child1 = new SidebarMenuItemDto(key: 'child-1', title: 'Child 1', route: 'admin.articles.index');
        $parent = new SidebarMenuItemDto(
            key: 'parent',
            title: 'Parent',
            children: [$child1, ['key' => 'child-2', 'title' => 'Child 2', 'url' => '/test']]
        );

        $this->assertTrue($parent->hasChildren());
        $children = $parent->getChildren();
        $this->assertCount(2, $children);
        $this->assertInstanceOf(SidebarMenuItemDto::class, $children[0]);
        $this->assertInstanceOf(SidebarMenuItemDto::class, $children[1]);
        $this->assertSame('child-1', $children[0]->key);
        $this->assertSame('child-2', $children[1]->key);
    }

    public function test_is_accessible_by_allows_unrestricted_items(): void
    {
        $dto = new SidebarMenuItemDto(key: 'public', title: 'Public Item');

        $this->assertTrue($dto->isAccessibleBy(null));
        $this->assertTrue($dto->isAccessibleBy($this->createMock(Authenticatable::class)));
    }

    public function test_is_accessible_by_fails_closed_for_guests(): void
    {
        $dto = new SidebarMenuItemDto(key: 'secret', title: 'Secret Item', permission: 'manage-articles');

        $this->assertFalse($dto->isAccessibleBy(null));
    }

    public function test_is_accessible_by_super_admin_permission_bypass(): void
    {
        config()->set('common.sidebar.super_admin_permissions', ['super admin', 'Super-Admin']);

        $dto = new SidebarMenuItemDto(key: 'restricted', title: 'Restricted Item', permission: 'special-permission');

        $user = new class implements Authenticatable {
            public function getAuthIdentifierName() { return 'id'; }
            public function getAuthIdentifier() { return 1; }
            public function getAuthPassword() { return ''; }
            public function getAuthPasswordName() { return 'password'; }
            public function getRememberToken() { return ''; }
            public function setRememberToken($value) {}
            public function getRememberTokenName() { return 'remember_token'; }
            public function hasPermissionTo(string $permission): bool {
                return $permission === 'super admin';
            }
        };

        $this->assertTrue($dto->isAccessibleBy($user));
    }

    public function test_is_accessible_by_super_admin_role_bypass(): void
    {
        config()->set('common.sidebar.super_admin_roles', ['super-admin', 'super admin']);

        $dto = new SidebarMenuItemDto(key: 'restricted', title: 'Restricted Item', permission: 'special-permission');

        $user = new class implements Authenticatable {
            public function getAuthIdentifierName() { return 'id'; }
            public function getAuthIdentifier() { return 1; }
            public function getAuthPassword() { return ''; }
            public function getAuthPasswordName() { return 'password'; }
            public function getRememberToken() { return ''; }
            public function setRememberToken($value) {}
            public function getRememberTokenName() { return 'remember_token'; }
            public function hasRole(string $role): bool {
                return $role === 'super-admin';
            }
        };

        $this->assertTrue($dto->isAccessibleBy($user));
    }

    public function test_generic_admin_role_does_not_bypass_permissions_by_default(): void
    {
        // By default, generic 'admin' is not in super_admin_roles
        config()->set('common.sidebar.super_admin_roles', ['super-admin', 'super admin']);

        $dto = new SidebarMenuItemDto(key: 'restricted', title: 'Restricted Item', permission: 'special-permission');

        $user = new class implements Authenticatable {
            public function getAuthIdentifierName() { return 'id'; }
            public function getAuthIdentifier() { return 1; }
            public function getAuthPassword() { return ''; }
            public function getAuthPasswordName() { return 'password'; }
            public function getRememberToken() { return ''; }
            public function setRememberToken($value) {}
            public function getRememberTokenName() { return 'remember_token'; }
            public function hasRole(string $role): bool {
                return $role === 'admin';
            }
            public function hasPermissionTo(string $permission): bool {
                return false;
            }
        };

        // Must fail closed because 'admin' is not super-admin and user lacks the permission
        $this->assertFalse($dto->isAccessibleBy($user));
    }

    public function test_is_accessible_by_respects_custom_super_admin_config_overrides(): void
    {
        config()->set('common.sidebar.super_admin_roles', ['custom_root']);
        config()->set('common.sidebar.super_admin_permissions', ['all_privileges']);

        $dto = new SidebarMenuItemDto(key: 'restricted', title: 'Restricted Item', permission: 'special-permission');

        $rootUser = new class implements Authenticatable {
            public function getAuthIdentifierName() { return 'id'; }
            public function getAuthIdentifier() { return 1; }
            public function getAuthPassword() { return ''; }
            public function getAuthPasswordName() { return 'password'; }
            public function getRememberToken() { return ''; }
            public function setRememberToken($value) {}
            public function getRememberTokenName() { return 'remember_token'; }
            public function hasRole(string $role): bool {
                return $role === 'custom_root';
            }
        };

        $oldSuperAdmin = new class implements Authenticatable {
            public function getAuthIdentifierName() { return 'id'; }
            public function getAuthIdentifier() { return 2; }
            public function getAuthPassword() { return ''; }
            public function getAuthPasswordName() { return 'password'; }
            public function getRememberToken() { return ''; }
            public function setRememberToken($value) {}
            public function getRememberTokenName() { return 'remember_token'; }
            public function hasRole(string $role): bool {
                return $role === 'super-admin';
            }
        };

        // Custom root matches
        $this->assertTrue($dto->isAccessibleBy($rootUser));
        // Old super-admin does not match overridden config
        $this->assertFalse($dto->isAccessibleBy($oldSuperAdmin));
    }

    public function test_is_accessible_by_catches_missing_permission_safely(): void
    {
        $dto = new SidebarMenuItemDto(
            key: 'multi-perm',
            title: 'Multi Perm',
            permission: ['non-existent-perm', 'valid-perm']
        );

        $user = new class implements Authenticatable {
            public function getAuthIdentifierName() { return 'id'; }
            public function getAuthIdentifier() { return 1; }
            public function getAuthPassword() { return ''; }
            public function getAuthPasswordName() { return 'password'; }
            public function getRememberToken() { return ''; }
            public function setRememberToken($value) {}
            public function getRememberTokenName() { return 'remember_token'; }
            public function hasPermissionTo(string $permission): bool {
                if ($permission === 'non-existent-perm') {
                    throw new \RuntimeException('PermissionDoesNotExist');
                }
                return $permission === 'valid-perm';
            }
        };

        // Should safely catch exception on non-existent-perm and succeed on valid-perm
        $this->assertTrue($dto->isAccessibleBy($user));
    }

    public function test_is_active_matches_url_and_children(): void
    {
        $child = new SidebarMenuItemDto(
            key: 'sub-active',
            title: 'Sub Active',
            url: 'http://localhost/admin/articles'
        );

        $parent = new SidebarMenuItemDto(
            key: 'parent-active',
            title: 'Parent',
            children: [$child]
        );

        $this->assertTrue($child->isActive('http://localhost/admin/articles'));
        $this->assertTrue($parent->isActive('http://localhost/admin/articles'));
        $this->assertFalse($parent->isActive('http://localhost/other-page'));
    }
}
