<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Standalone;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Studiobarg\User\Domain\Ports\OtpSenderPortInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Tests\TestCase;

final class UserPackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_registration_verification_login_and_reset_without_other_studiobarg_modules(): void
    {
        $this->assertFalse(class_exists(\Studiobarg\Notification\Providers\NotificationServiceProvider::class));
        $this->assertFalse(Route::has('admin.users.index'));
        $this->assertFalse(Route::has('api.v1.auth.login'));
        $this->assertFalse(Route::has('login.otp.send'));
        $this->assertSame(UserModel::class, config('auth.providers.users.model'));
        $this->assertInstanceOf(\App\Models\User::class, \App\Models\User::factory()->make());
        Notification::fake();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->post(route('register.store'), [
            'name' => 'Fixture User', 'email' => 'fixture@example.com',
            'password' => 'Fixture-password-2026', 'password_confirmation' => 'Fixture-password-2026',
        ])->assertRedirect(route('verification.notice'));
        $user = UserModel::where('email', 'fixture@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('user.panel.dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
            'id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->get($url)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('user.panel.dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Password::broker()->createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email,
            'password' => 'New-fixture-password-2026', 'password_confirmation' => 'New-fixture-password-2026'])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('New-fixture-password-2026', $user->fresh()->password));
        $this->post(route('login.store'), ['identifier' => $user->email, 'password' => 'New-fixture-password-2026'])->assertRedirect();
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_failed_otp_delivery_leaves_no_usable_code(): void
    {
        $this->assertFalse(app(OtpSenderPortInterface::class)->sendOtp('09123456789', '123456'));
        $user = UserModel::factory()->create(['mobile' => '09123456789']);
        $result = app(OtpAuthServiceInterface::class)->sendOtpForLogin(new Mobile($user->mobile));
        $this->assertTrue($result['success']); // uniform public response to avoid account enumeration
        $this->assertFalse(OtpService::exists($user->mobile, 'login'));
        $this->assertSame('failed', $result['otp_log']->fresh()->status);
    }

    public function test_configured_spatie_roles_work_without_a_required_sibling_module(): void
    {
        $roleModel = config('permission.models.role');
        $permissionModel = config('permission.models.permission');
        $permission = $permissionModel::create(['name' => 'manage users', 'guard_name' => 'web']);
        $role = $roleModel::create(['name' => 'user manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $roleModel::create(['name' => 'api manager', 'guard_name' => 'api']);
        $user = UserModel::factory()->create();
        $user->assignRole($role);
        $this->assertTrue($user->fresh()->hasPermissionTo('manage users'));
        $this->assertTrue((new \Studiobarg\User\Presentation\Policies\UserPolicy())->index($user->fresh()));
        $form = new \Studiobarg\User\Presentation\ViewModels\UserFormViewModel($user->fresh());
        $this->assertSame(['user manager'], array_map(fn ($item) => (string) $item->name, $form->roles()));
        $this->assertTrue($form->hasRole('user manager'));
    }

}
