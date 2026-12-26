<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

class AuthValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_requires_identifier(): void
    {
        $response = $this->post(route('login.store'), [
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('identifier');
    }

    public function test_login_requires_password(): void
    {
        $response = $this->post(route('login.store'), [
            'identifier' => 'test@example.com',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_register_email_requires_all_fields(): void
    {
        $response = $this->post(route('register.email'), []);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_register_email_validates_email_format(): void
    {
        $response = $this->post(route('register.email'), [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_register_email_validates_password_confirmation(): void
    {
        $response = $this->post(route('register.email'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'differentpassword',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_register_username_validates_username_format(): void
    {
        $response = $this->post(route('register.username'), [
            'name' => 'Test User',
            'username' => 'test@user', // Invalid: contains @
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_register_username_validates_min_length(): void
    {
        $response = $this->post(route('register.username'), [
            'name' => 'Test User',
            'username' => 'ab', // Too short
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_register_mobile_validates_mobile_format(): void
    {
        $response = $this->post(route('register.mobile.send-otp'), [
            'mobile' => '12345', // Invalid format
            'name' => 'Test User',
        ]);

        $response->assertSessionHasErrors('mobile');
    }

    public function test_register_mobile_requires_name(): void
    {
        $response = $this->post(route('register.mobile.send-otp'), [
            'mobile' => '09123456789',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_register_mobile_validates_name_min_length(): void
    {
        $response = $this->post(route('register.mobile.send-otp'), [
            'mobile' => '09123456789',
            'name' => 'A', // Too short
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_send_otp_requires_mobile(): void
    {
        $response = $this->post(route('login.otp.send'), []);

        $response->assertSessionHasErrors('mobile');
    }

    public function test_send_otp_validates_mobile_format(): void
    {
        $response = $this->post(route('login.otp.send'), [
            'mobile' => '12345',
        ]);

        $response->assertSessionHasErrors('mobile');
    }

    public function test_verify_otp_requires_otp(): void
    {
        session(['login_mobile' => '9123456789']);

        $response = $this->post(route('login.otp.verify.store'), []);

        $response->assertSessionHasErrors('otp');
    }

    public function test_reset_password_validates_password_confirmation(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $otp = \Studiobarg\User\Infrastructure\Services\OtpService::generate();
        \Studiobarg\User\Infrastructure\Services\OtpService::store('9123456789', $otp, 'reset_password');

        session(['reset_mobile' => '9123456789']);

        $response = $this->post(route('password.reset.verify.store'), [
            'otp' => (string) $otp,
            'password' => 'newpassword123',
            'password_confirmation' => 'differentpassword',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_reset_password_validates_password_strength(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $otp = \Studiobarg\User\Infrastructure\Services\OtpService::generate();
        \Studiobarg\User\Infrastructure\Services\OtpService::store('9123456789', $otp, 'reset_password');

        session(['reset_mobile' => '9123456789']);

        $response = $this->post(route('password.reset.verify.store'), [
            'otp' => (string) $otp,
            'password' => '123', // Too weak
            'password_confirmation' => '123',
        ]);

        $response->assertSessionHasErrors('password');
    }
}

