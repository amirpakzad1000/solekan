<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Standalone;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Tests\TestCase;

final class RolePermissionPackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_persistent_guard_boundary_and_bounded_role_listing_queries(): void
    {
        $permission = PermissionModel::create(['name' => 'read content', 'guard_name' => 'web']);
        for ($i = 0; $i < 8; ++$i) {
            RoleModel::create(['name' => 'editor-'.$i, 'guard_name' => 'web'])->givePermissionTo($permission);
        }
        RoleModel::create(['name' => 'editor-0', 'guard_name' => 'api']);
        $web = AuthContext::fromGuard('web');
        $admin = AuthContext::create(AuthContext::TYPE_ADMIN, 'web');
        $repo = app(RoleRepositoryInterface::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $roles = $repo->allForContext($admin);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertCount(8, $roles);
        $this->assertLessThanOrEqual(2, $queryCount);
        $this->assertTrue($repo->nameExistsForContext('editor-0', $web));
        $this->assertSame($repo->findByNameForContext('editor-0', $web)->getId(),
            app(RoleRepositoryInterface::class)->findByNameForContext('editor-0', $admin)->getId());
        $this->assertCount(1, $repo->allForContext(AuthContext::fromGuard('api')));
        $this->assertNull($repo->findByName('editor-1', 'api'));
    }

    public function test_http_grants_require_management_and_affected_permissions(): void
    {
        $this->assertTrue(Route::has('role-permissions.index'));
        $this->assertSame(RoleModel::class, config('permission.models.role'));
        foreach (['manage role_permissions', 'read content', 'write content', 'super admin'] as $name) {
            PermissionModel::create(['name' => $name, 'guard_name' => 'web']);
        }
        $model = config('auth.providers.users.model');
        $user = $model::factory()->create();
        $this->actingAs($user);
        $this->get(route('role-permissions.index'))->assertForbidden();
        Gate::define('manage role_permissions', fn ($actor) => $actor->id === $user->id);
        Gate::define('read content', fn ($actor) => $actor->id === $user->id);
        $this->get(route('role-permissions.index'))->assertOk();
        $this->post(route('role-permissions.store'), ['name' => 'reader', 'permissions' => ['write content']])->assertForbidden();
        $this->post(route('role-permissions.store'), ['name' => 'reader', 'permissions' => ['super admin']])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'reader']);
        $this->post(route('role-permissions.store'), ['name' => 'reader', 'permissions' => ['read content']])->assertRedirect(route('role-permissions.index'));
        $role = RoleModel::findByName('reader', 'web');
        $this->assertTrue($role->hasPermissionTo('read content'));
        $this->put(route('role-permissions.update', $role->id), ['name' => 'reader-new', 'permissions' => ['read content']])->assertRedirect(route('role-permissions.index'));
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'reader-new']);
    }
}
