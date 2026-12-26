<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Infrastructure\Cache\UserCacheService;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Infrastructure\Services\OtpAuthService;
use Tests\TestCase;

class UserPackageHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_logout_is_rejected_with_method_not_allowed(): void
    {
        $user = UserModel::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/logout')
            ->assertStatus(405);
    }

    public function test_user_cache_service_works_on_non_taggable_array_cache_driver(): void
    {
        $nonTaggableRepo = new Repository(new ArrayStore());
        $cacheService = new UserCacheService($nonTaggableRepo);

        $calls = 0;
        $value1 = $cacheService->remember('k1', function () use (&$calls) {
            $calls++;
            return 'cached-user';
        });
        $value2 = $cacheService->remember('k1', function () use (&$calls) {
            $calls++;
            return 'recomputed';
        });

        $this->assertSame('cached-user', $value1);
        $this->assertSame('cached-user', $value2);
        $this->assertSame(1, $calls);

        $cacheService->flush();

        $value3 = $cacheService->remember('k1', fn () => 'fresh-user');
        $this->assertSame('fresh-user', $value3);
    }

    public function test_otp_auth_service_never_logs_plaintext_otp_and_avoids_enumeration(): void
    {
        Log::spy();

        $service = app(OtpAuthService::class);
        $missingResult = $service->sendOtpForLogin(new Mobile('09120000001'));

        $this->assertTrue($missingResult['success']);

        $user = UserModel::factory()->create(['mobile' => '9120000002']);
        $existingResult = $service->sendOtpForLogin(new Mobile('09120000002'));

        $this->assertTrue($existingResult['success']);
        $this->assertSame($missingResult['message'], $existingResult['message']);

        Log::shouldNotHaveReceived('info', function ($message, $context = []) {
            return is_array($context) && array_key_exists('otp', $context);
        });
        Log::shouldNotHaveReceived('warning', function ($message, $context = []) {
            return is_array($context) && array_key_exists('otp', $context);
        });
    }

    public function test_non_super_admin_cannot_escalate_to_super_admin_via_user_update(): void
    {
        $this->seed(RolePermissionTableSeeder::class);

        $admin = UserModel::factory()->create();
        $admin->assignRole(RoleModel::ROLE_ADMIN);
        $admin->givePermissionTo('manage users');

        $target = UserModel::factory()->create();
        $target->assignRole(RoleModel::ROLE_USER);

        $response = $this->actingAs($admin, 'web')
            ->put(route('admin.users.update', $target->id), [
                'name'   => $target->name,
                'email'  => $target->email,
                'status' => UserModel::STATUS_ACTIVE,
                'roles'  => [RoleModel::ROLE_SUPER_ADMIN],
            ]);

        $response->assertRedirect();
        $this->assertFalse($target->fresh()->hasRole(RoleModel::ROLE_SUPER_ADMIN));
    }

    public function test_authorized_admin_can_manually_verify_user_email_via_patch_and_get_returns_405(): void
    {
        $this->seed(RolePermissionTableSeeder::class);

        $admin = UserModel::factory()->create();
        $admin->assignRole(RoleModel::ROLE_ADMIN);
        $admin->givePermissionTo('manage users');

        $target = UserModel::factory()->unverified()->create();
        $this->assertFalse($target->hasVerifiedEmail());

        $manualVerifyUrl = route('admin.users.manualVerify', $target->id);

        // GET must be rejected with 405 Method Not Allowed
        $this->actingAs($admin, 'web')
            ->get($manualVerifyUrl)
            ->assertStatus(405);

        // Admin index renders a PATCH form (never a GET anchor link) for manualVerify
        $indexResponse = $this->actingAs($admin, 'web')
            ->get(route('admin.users.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('action="' . $manualVerifyUrl . '"', false);
        $indexResponse->assertSee('name="_method" value="PATCH"', false);
        $indexResponse->assertDontSee('href="' . $manualVerifyUrl . '"', false);

        // Regular non-admin user must be denied
        $regularUser = UserModel::factory()->create();
        $this->actingAs($regularUser, 'web')
            ->patchJson($manualVerifyUrl)
            ->assertStatus(403);
        $this->assertFalse($target->fresh()->hasVerifiedEmail());

        // Authorized admin PATCH succeeds
        $this->actingAs($admin, 'web')
            ->patchJson($manualVerifyUrl)
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertTrue($target->fresh()->hasVerifiedEmail());
    }

    public function test_login_redirects_regular_user_to_front_home_and_denies_dashboard(): void
    {
        $this->seed(RolePermissionTableSeeder::class);

        $regularUser = UserModel::factory()->create([
            'email'    => 'member@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123!'),
        ]);
        $regularUser->assignRole(RoleModel::ROLE_USER);

        $regularLogin = $this->post(route('login.store'), [
            'identifier' => 'member@example.com',
            'password'   => 'Secret123!',
        ]);
        $regularLogin->assertRedirect(url('/'));
        $this->assertAuthenticatedAs($regularUser, 'web');

        $this->followingRedirects()->get('/')->assertStatus(200);
        $this->get(route('dashboard'))->assertStatus(403);
    }

    public function test_login_redirects_admin_and_super_admin_to_dashboard_with_200(): void
    {
        $this->seed(RolePermissionTableSeeder::class);

        $superAdmin = UserModel::factory()->create([
            'email'    => 'root@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123!'),
        ]);
        $superAdmin->assignRole(RoleModel::ROLE_SUPER_ADMIN);

        $adminLogin = $this->post(route('login.store'), [
            'identifier' => 'root@example.com',
            'password'   => 'Secret123!',
        ]);
        $adminLogin->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($superAdmin, 'web');
        $this->get(route('dashboard'))->assertStatus(200);

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest('web');

        // Hyphenated 'super-admin' role variant is also authorized cleanly on 'web' guard
        $hyphenRole = RoleModel::firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web'],
            ['id' => (string) \Illuminate\Support\Str::uuid()]
        );
        $hyphenAdmin = UserModel::factory()->create([
            'email'    => 'hyphen@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123!'),
        ]);
        $hyphenAdmin->assignRole($hyphenRole);

        $this->post(route('login.store'), [
            'identifier' => 'hyphen@example.com',
            'password'   => 'Secret123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($hyphenAdmin, 'web');
        $this->get(route('dashboard'))->assertStatus(200);
    }
}
