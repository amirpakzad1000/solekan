<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Tests\TestCase;

class RegisterMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_send_otp_for_registration(): void
    {
        $response = $this->post(route('register.mobile.send-otp'), [
            'mobile' => '09123456789',
            'name' => 'Test User',
        ]);

        $response->assertRedirect(route('register.mobile.verify'));
        $response->assertSessionHas('success');
        $this->assertTrue(Cache::has('otp_register_9123456789'));
    }

    public function test_user_cannot_register_with_existing_mobile(): void
    {
        User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $response = $this->post(route('register.mobile.send-otp'), [
            'mobile' => '09123456789',
            'name' => 'Test User',
        ]);

        // Prevent user enumeration: uniform response without storing OTP for existing mobile
        $response->assertRedirect(route('register.mobile.verify'));
        $response->assertSessionHas('success');
        $this->assertFalse(Cache::has('otp_register_9123456789'));
    }

    public function test_user_can_register_with_valid_otp(): void
    {
        $otp = OtpService::generate();
        OtpService::store('9123456789', $otp, 'register');

        session([
            'register_mobile' => '9123456789',
            'register_name' => 'Test User',
        ]);

        $response = $this->post(route('register.mobile.verify.store'), [
            'otp' => (string) $otp,
        ]);

        $response->assertRedirect(url('/'));
        $this->assertDatabaseHas('users', [
            'mobile' => '9123456789',
            'name' => 'Test User',
        ]);
        $this->assertAuthenticated();
    }

    public function test_user_cannot_register_with_invalid_otp(): void
    {
        session([
            'register_mobile' => '9123456789',
            'register_name' => 'Test User',
        ]);

        $response = $this->post(route('register.mobile.verify.store'), [
            'otp' => '000000',
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertDatabaseMissing('users', [
            'mobile' => '9123456789',
        ]);
    }
}







