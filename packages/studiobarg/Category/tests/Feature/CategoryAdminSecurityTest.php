<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Category\Infrastructure\Models\CategoryTranslationModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class CategoryAdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithManagePermission(): UserModel
    {
        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');

        $user = UserModel::factory()->create();
        $perm = PermissionModel::firstOrCreate(['name' => 'manage categories', 'guard_name' => 'web']);
        $role = RoleModel::firstOrCreate(['name' => 'category-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
        $user->assignRole($role);

        return $user;
    }

    public function test_unauthenticated_and_unauthorized_users_are_denied_fail_closed(): void
    {
        $this->get(route('admin.category.index'))->assertRedirect();

        $unauthorized = UserModel::factory()->create();
        $this->actingAs($unauthorized, 'web');

        $this->get(route('admin.category.index'))->assertStatus(403);
        $this->get(route('admin.category.create'))->assertStatus(403);
        $this->post(route('admin.category.store'), [
            'context' => 'blog',
            'translations' => ['fa' => ['name' => 'تست']],
        ])->assertStatus(403);
    }

    public function test_admin_routes_enforce_csrf_and_throttle_middleware(): void
    {
        $storeRoute = Route::getRoutes()->getByName('admin.category.store');
        $updateRoute = Route::getRoutes()->getByName('admin.category.update');
        $deleteRoute = Route::getRoutes()->getByName('admin.category.destroy');

        self::assertNotNull($storeRoute);
        self::assertNotNull($updateRoute);
        self::assertNotNull($deleteRoute);

        foreach ([$storeRoute, $updateRoute, $deleteRoute] as $route) {
            $middleware = $route->gatherMiddleware();
            self::assertContains('web', $middleware);
            self::assertContains('throttle:category-admin', $middleware);
        }
    }

    public function test_authorized_admin_crud_cycle_validation_and_xss_escaping(): void
    {
        $admin = $this->createUserWithManagePermission();
        $this->actingAs($admin, 'web');
        app()->setLocale('fa');

        $xssName = '<script>alert("xss")</script>دسته امن';

        $this->post(route('admin.category.store'), [
            'context' => 'Portfolio',
            'is_active' => '1',
            'translations' => [
                'fa' => ['name' => $xssName, 'description' => '<img src=x onerror=alert(1)>'],
                'en' => ['name' => 'Safe Portfolio'],
            ],
        ])->assertRedirect(route('admin.category.index', ['context' => 'portfolio']))
            ->assertSessionHasNoErrors();

        $parent = EloquentCategory::query()->where('type', 'portfolio')->firstOrFail();

        $indexResp = $this->get(route('admin.category.index', ['context' => 'portfolio']));
        $indexResp->assertOk();
        $indexResp->assertDontSee('<script>alert("xss")</script>', false);
        $indexResp->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        // Create child under parent
        $this->post(route('admin.category.store'), [
            'context' => 'portfolio',
            'parent_id' => $parent->id,
            'is_active' => '1',
            'translations' => ['fa' => ['name' => 'زیرمجموعه']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $child = EloquentCategory::query()->where('parent_id', $parent->id)->firstOrFail();

        // Edit page loads cleanly and excludes self/descendants from parent options
        $editResp = $this->get(route('admin.category.edit', $parent->id));
        $editResp->assertOk();
        $editResp->assertDontSee('value="' . $child->id . '"', false);

        // Attempting to set child as parent's parent via HTTP PUT fails validation
        $this->put(route('admin.category.update', $parent->id), [
            'context' => 'portfolio',
            'parent_id' => $child->id,
            'is_active' => '1',
            'translations' => ['fa' => ['name' => 'ریشه']],
        ])->assertSessionHasErrors('parent_id');

        // Re-rooting child (clearing parent_id) succeeds
        $this->put(route('admin.category.update', $child->id), [
            'context' => 'portfolio',
            'parent_id' => '',
            'is_active' => '1',
            'translations' => ['fa' => ['name' => 'زیرمجموعه آزاد']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        self::assertNull($child->fresh()?->parent_id);

        // Delete both now that parent has no children
        $this->delete(route('admin.category.destroy', $child->id))->assertRedirect();
        $this->delete(route('admin.category.destroy', $parent->id))->assertRedirect();

        self::assertSame(0, EloquentCategory::query()->count());
        self::assertSame(0, CategoryTranslationModel::query()->count());
    }
}
