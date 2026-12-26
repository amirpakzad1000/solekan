<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Presentation\ViewModels\UserFormViewModel;

final class UserFormViewModelTest extends TestCase
{
    public function test_user_form_view_model_loads_roles_as_dtos(): void
    {
        $roleRepo = $this->createMock(RoleRepositoryInterface::class);

        $role1 = Role::create(
            RoleName::fromString('admin'),
            GuardName::fromString('web'),
            [],
            null,
            'role-uuid-1'
        );
        $role2 = Role::create(
            RoleName::fromString('user'),
            GuardName::fromString('web'),
            [],
            null,
            'role-uuid-2'
        );

        $roleRepo->method('all')->willReturn([$role1, $role2]);

        $viewModel = new UserFormViewModel(null, $roleRepo);

        $roles = $viewModel->roles();
        $this->assertCount(2, $roles);
        $this->assertInstanceOf(RoleDTO::class, $roles[0]);
        $this->assertEquals('admin', (string) $roles[0]->name);
        $this->assertEquals('user', (string) $roles[1]->name);
        $this->assertEquals('admin', $roles[0]->getNameValue());
    }

    public function test_user_form_view_model_statuses(): void
    {
        $viewModel = new UserFormViewModel();
        $statuses = $viewModel->statuses();

        $this->assertArrayHasKey('active', $statuses);
        $this->assertArrayHasKey('inactive', $statuses);
        $this->assertArrayHasKey('ban', $statuses);

        $this->assertTrue($viewModel->isStatusSelected('active'));
        $this->assertFalse($viewModel->isStatusSelected('ban'));
    }

    public function test_user_form_view_model_edit_mode(): void
    {
        $createVm = new UserFormViewModel();
        $this->assertFalse($createVm->isEdit());
        $this->assertNull($createVm->user());

        $user = new UserModel();
        $user->exists = true;
        $user->name = 'Active Admin';
        $user->status = 'ban';

        $editVm = new UserFormViewModel($user);
        $this->assertTrue($editVm->isEdit());
        $this->assertSame($user, $editVm->user());
        $this->assertTrue($editVm->isStatusSelected('ban'));
        $this->assertFalse($editVm->isStatusSelected('active'));
    }
}
