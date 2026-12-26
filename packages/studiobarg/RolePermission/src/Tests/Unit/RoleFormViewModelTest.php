<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\RolePermission\Application\DTOs\PermissionDTO;
use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Infrastructure\Services\ConfigPermissionRegistry;
use Studiobarg\RolePermission\Presentation\ViewModels\RoleFormViewModel;

class RoleFormViewModelTest extends TestCase
{
    /** @test */
    public function view_model_groups_permissions_via_ocp_registry(): void
    {
        $registry = new ConfigPermissionRegistry('web');
        $registry->registerGroup('security', 'امنیت و دسترسی‌های کلیدی', 'dw-shield');
        $registry->registerGroup('users', 'مدیریت کاربران و دسترسی‌ها', 'dw-user1');
        $registry->registerGroup('content', 'مدیریت محتوا', 'dw-file');
        $registry->register('super admin', 'security', 'مدیر کل');
        $registry->register('manage users', 'users', 'مدیریت کاربران');
        $registry->register('view users', 'users', 'مشاهده کاربران');
        $registry->register('articles.manage', 'content', 'مدیریت مقالات');

        $permissions = [
            new PermissionDTO('1', PermissionName::fromString('super admin'), GuardName::default()),
            new PermissionDTO('2', PermissionName::fromString('manage users'), GuardName::default()),
            new PermissionDTO('3', PermissionName::fromString('view users'), GuardName::default()),
            new PermissionDTO('4', PermissionName::fromString('articles.manage'), GuardName::default()),
        ];

        $viewModel = RoleFormViewModel::forCreate($permissions, $registry);
        $grouped = $viewModel->getGroupedPermissions();

        $this->assertArrayHasKey('security', $grouped);
        $this->assertArrayHasKey('users', $grouped);
        $this->assertArrayHasKey('content', $grouped);

        $this->assertCount(2, $grouped['users']['permissions']);
        $this->assertEquals('امنیت و دسترسی‌های کلیدی', $grouped['security']['title']);
        $this->assertEquals('مدیریت کاربران و دسترسی‌ها', $grouped['users']['title']);
        $this->assertEquals('مدیریت مقالات', $viewModel->getPermissionLabel($permissions[3]));
    }

    /** @test */
    public function view_model_correctly_identifies_edit_state_and_role_properties(): void
    {
        $role = new RoleDTO(
            id: 'role-uuid-123',
            name: RoleName::fromString('editor'),
            guardName: GuardName::default(),
            permissions: ['articles.create', 'comments.moderate']
        );

        $viewModel = RoleFormViewModel::forEdit($role, []);

        $this->assertTrue($viewModel->isEdit());
        $this->assertFalse($viewModel->isSuperAdmin());
        $this->assertEquals('editor', $viewModel->getRoleName());
        $this->assertEquals('role-uuid-123', $viewModel->getRoleId());

        $this->assertTrue($viewModel->hasPermission('articles.create'));
        $this->assertFalse($viewModel->hasPermission('manage users'));
    }

    /** @test */
    public function view_model_accurately_detects_super_admin_role(): void
    {
        $superAdmin = new RoleDTO(
            id: 'role-super-admin',
            name: RoleName::fromString('super admin'),
            guardName: GuardName::default(),
            permissions: ['super admin']
        );

        $viewModel = RoleFormViewModel::forEdit($superAdmin, []);

        $this->assertTrue($viewModel->isSuperAdmin());
    }
}
