<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Tests\TestCase;

class AuthIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_login_flow_with_password(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Visit login page
        $response = $this->get(route('login'));
        $response->assertStatus(200);

        // Login with email and password
        $response = $this->post(route('login.store'), [
            'identifier' => 'test@example.com',
            'password' => 'password123',
            'remember' => false,
        ]);

        $response->assertRedirect(url('/'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_complete_otp_login_flow(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        // Step 1: Send OTP
        $response = $this->post(route('login.otp.send'), [
            'mobile' => '09123456789',
        ]);

        $response->assertRedirect(route('login.otp.verify'));
        $response->assertSessionHas('success');
        $this->assertTrue(OtpService::exists('9123456789', 'login'));

        // Step 2: Verify OTP and login
        $otp = OtpService::get('9123456789', 'login');
        $response = $this->post(route('login.otp.verify.store'), [
            'otp' => (string) $otp,
        ]);

        $response->assertRedirect(url('/'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_complete_email_registration_flow(): void
    {
        // Visit registration page
        $response = $this->get(route('register'));
        $response->assertStatus(200);

        // Register with email
        $response = $this->post(route('register.email'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(url('/'));
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);
        $this->assertAuthenticated();
    }

    public function test_complete_mobile_registration_flow(): void
    {
        // Step 1: Visit mobile registration page
        $response = $this->get(route('register.mobile.index'));
        $response->assertStatus(200);

        // Step 2: Send OTP for registration
        $response = $this->post(route('register.mobile.send-otp'), [
            'mobile' => '09123456789',
            'name' => 'Test User',
        ]);

        $response->assertRedirect(route('register.mobile.verify'));
        $response->assertSessionHas('success');
        $this->assertTrue(OtpService::exists('9123456789', 'register'));

        // Step 3: Verify OTP and register
        $otp = OtpService::get('9123456789', 'register');
        $this->assertNotNull($otp, 'OTP should be stored');
        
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

    public function test_complete_password_reset_flow(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
            'password' => Hash::make('oldpassword'),
        ]);

        // Step 1: Visit password reset page
        $response = $this->get(route('password.reset.index'));
        $response->assertStatus(200);

        // Step 2: Send OTP for password reset
        $response = $this->post(route('password.reset.send-otp'), [
            'mobile' => '09123456789',
        ]);

        $response->assertRedirect(route('password.reset.verify'));
        $response->assertSessionHas('success');

        // Step 3: Verify OTP and reset password
        $otp = OtpService::get('9123456789', 'reset_password');
        $this->assertNotNull($otp, 'OTP should be stored');
        
        $response = $this->post(route('password.reset.verify.store'), [
            'otp' => (string) $otp,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        // Verify password was changed
        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $this->assertGuest();
    }
}

