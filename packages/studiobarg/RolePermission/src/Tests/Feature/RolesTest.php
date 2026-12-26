<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_permitted_user_can_see_index(): void
    {
        $this->actAsAdmin();
        $this->get(route('role-permissions.index'))->assertOk();
    }

    public function test_normal_user_can_not_see_index(): void
    {
        $this->actAsUser();
        $this->get(route('role-permissions.index'))->assertStatus(403);
    }

    public function test_permitted_user_can_store_roles(): void
    {
        $this->actAsAdmin();
        $this->post(route('role-permissions.store'), [
            'name'        => 'testtest',
            'permissions' => [
                'test.read',
                'test.write',
            ],
        ])->assertRedirect(route('role-permissions.index'));

        $this->assertEquals(count(Role::getRoleDefinitions()) + 1, RoleModel::count());
    }

    public function test_normal_user_can_not_store_roles(): void
    {
        $this->actAsUser();
        $this->post(route('role-permissions.store'), [
            'name'        => 'testtest',
            'permissions' => [
                'test.read',
                'test.write',
            ],
        ])->assertStatus(403);

        $this->assertEquals(count(Role::getRoleDefinitions()), RoleModel::count());
    }

    public function test_permitted_user_can_see_edit(): void
    {
        $this->actAsAdmin();
        $role = $this->createRole();
        $this->get(route('role-permissions.edit', $role->id))->assertOk();
    }

    public function test_normal_user_can_not_see_edit(): void
    {
        $this->actAsUser();
        $role = $this->createRole();
        $this->get(route('role-permissions.edit', $role->id))->assertStatus(403);
    }

    public function test_permitted_user_can_update_roles(): void
    {
        $this->actAsAdmin();
        $role = $this->createRole();
        $this->patch(route('role-permissions.update', $role->id), [
            'name'        => 'testtest2323',
            'id'          => $role->id,
            'permissions' => [
                'test.write',
            ],
        ])->assertRedirect(route('role-permissions.index'));

        $this->assertEquals('testtest2323', $role->fresh()->name);
    }

    public function test_normal_user_can_not_update_roles(): void
    {
        $this->actAsUser();
        $role = $this->createRole();
        $this->patch(route('role-permissions.update', $role->id), [
            'name'        => 'testtest2323',
            'id'          => $role->id,
            'permissions' => [
                'test.write',
            ],
        ])->assertStatus(403);

        $this->assertEquals($role->name, $role->fresh()->name);
    }

    public function test_permitted_user_can_delete_role(): void
    {
        $this->actAsAdmin();
        $role = $this->createRole();
        $this->delete(route('role-permissions.destroy', $role->id))->assertOk();
        $this->assertEquals(count(Role::getRoleDefinitions()), RoleModel::count());
    }

    public function test_normal_user_can_not_delete_role(): void
    {
        $this->actAsUser();
        $role = $this->createRole();
        $this->delete(route('role-permissions.destroy', $role->id))->assertStatus(403);
        $this->assertEquals(count(Role::getRoleDefinitions()) + 1, RoleModel::count());
    }

    private function createUser(): void
    {
        $this->actingAs(UserModel::factory()->create());
        $this->seed(RolePermissionTableSeeder::class);
        PermissionModel::firstOrCreate(['name' => 'test.read', 'guard_name' => 'web']);
        PermissionModel::firstOrCreate(['name' => 'test.write', 'guard_name' => 'web']);
    }

    private function actAsUser(): void
    {
        $this->createUser();
    }

    private function actAsAdmin(): void
    {
        $this->createUser();
        auth()->user()->assignRole(RoleModel::ROLE_ADMIN);
        auth()->user()->givePermissionTo(Permission::PERMISSION_MANAGE_ROLE_PERMISSION);
    }

    public function createRole(): RoleModel
    {
        return RoleModel::create(['name' => 'testtest', 'guard_name' => 'web'])->syncPermissions([
            'test.read',
            'test.write',
        ]);
    }
}
