<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Tests\TestCase;

class ResetPasswordWithOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_send_otp_for_password_reset(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $response = $this->post(route('password.reset.send-otp'), [
            'mobile' => '09123456789',
        ]);

        $response->assertRedirect(route('password.reset.verify'));
        $response->assertSessionHas('success');
        $this->assertTrue(OtpService::exists('9123456789', 'reset_password'));
    }

    public function test_user_cannot_reset_password_with_invalid_otp(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
            'password' => Hash::make('oldpassword'),
        ]);

        session(['reset_mobile' => '9123456789']);

        $response = $this->post(route('password.reset.verify.store'), [
            'mobile' => '09123456789',
            'otp' => '000000',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertSessionHasErrors('otp');
    }

    public function test_user_can_reset_password_with_valid_otp(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
            'password' => Hash::make('oldpassword'),
        ]);

        $otp = OtpService::generate();
        OtpService::store('9123456789', $otp, 'reset_password');

        session(['reset_mobile' => '9123456789']);

        $response = $this->post(route('password.reset.verify.store'), [
            'mobile' => '09123456789',
            'otp' => (string) $otp,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
    }

    public function test_user_cannot_reset_password_with_weak_password(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $otp = OtpService::generate();
        OtpService::store('9123456789', $otp, 'reset_password');

        session(['reset_mobile' => '9123456789']);

        $response = $this->post(route('password.reset.verify.store'), [
            'mobile' => '09123456789',
            'otp' => (string) $otp,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');

        $user->refresh();
        $this->assertTrue(Hash::check('OldPassword123!', $user->password));
    }

    public function test_user_cannot_reset_password_with_mismatched_passwords(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $otp = OtpService::generate();
        OtpService::store('9123456789', $otp, 'reset_password');

        session(['reset_mobile' => '9123456789']);

        $response = $this->post(route('password.reset.verify.store'), [
            'mobile' => '09123456789',
            'otp' => (string) $otp,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);

        $response->assertSessionHasErrors('password');
    }
}





