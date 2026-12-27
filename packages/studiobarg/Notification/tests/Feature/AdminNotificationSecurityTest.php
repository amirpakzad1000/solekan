<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class AdminNotificationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');
    }

    private function createAdminUser(): UserModel
    {
        $user = UserModel::factory()->create();
        RoleModel::firstOrCreate(['name' => RoleModel::ROLE_SUPER_ADMIN, 'guard_name' => 'web']);
        $user->assignRole(RoleModel::ROLE_SUPER_ADMIN);

        return $user;
    }

    private function createRegularUser(): UserModel
    {
        return UserModel::factory()->create();
    }

    #[Test]
    public function guest_is_redirected_to_login_when_accessing_admin_notifications(): void
    {
        $response = $this->get(route('admin.notifications.index'));

        $response->assertRedirect();
    }

    #[Test]
    public function non_admin_authenticated_user_receives_403_forbidden(): void
    {
        $regularUser = $this->createRegularUser();

        $response = $this->actingAs($regularUser, 'web')
            ->get(route('admin.notifications.index'));

        $response->assertStatus(403);
    }

    #[Test]
    public function non_admin_authenticated_user_receives_403_forbidden_on_templates(): void
    {
        $regularUser = $this->createRegularUser();

        $response = $this->actingAs($regularUser, 'web')
            ->get(route('admin.notifications.templates.index'));

        $response->assertStatus(403);
    }

    #[Test]
    public function admin_user_can_access_admin_notifications(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.notifications.index'));

        $response->assertSuccessful();
    }
}
