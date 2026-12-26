<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Tests\TestCase;

class LoginWithMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_send_otp_for_login(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $response = $this->post(route('login.otp.send'), [
            'mobile' => '09123456789',
        ]);

        $response->assertRedirect(route('login.otp.verify'));
        $response->assertSessionHas('success');
        $this->assertTrue(Cache::has('otp_login_9123456789'));
    }

    public function test_user_cannot_send_otp_with_invalid_mobile(): void
    {
        $response = $this->post(route('login.otp.send'), [
            'mobile' => '12345',
        ]);

        $response->assertSessionHasErrors('mobile');
    }

    public function test_user_cannot_send_otp_for_unregistered_mobile(): void
    {
        $response = $this->post(route('login.otp.send'), [
            'mobile' => '09123456789',
        ]);

        // Prevent user enumeration: uniform response without storing OTP for unregistered mobile
        $response->assertRedirect(route('login.otp.verify'));
        $response->assertSessionHas('success');
        $this->assertFalse(Cache::has('otp_login_9123456789'));
    }

    public function test_user_can_login_with_valid_otp(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $otp = OtpService::generate();
        OtpService::store('9123456789', $otp, 'login');

        session(['login_mobile' => '9123456789']);

        $response = $this->post(route('login.otp.verify.store'), [
            'otp' => (string) $otp,
        ]);

        $response->assertRedirect(url('/'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_otp(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        session(['login_mobile' => '9123456789']);

        $response = $this->post(route('login.otp.verify.store'), [
            'otp' => '000000',
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_user_cannot_login_with_expired_otp(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $otp = OtpService::generate();
        OtpService::store('9123456789', $otp, 'login', 1); // 1 second expiry

        session(['login_mobile' => '9123456789']);

        sleep(2); // Wait for expiry

        $response = $this->post(route('login.otp.verify.store'), [
            'otp' => (string) $otp,
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }
}







