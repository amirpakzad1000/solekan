<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_view_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertViewIs('User::Front.auth.login');
        $response->assertSee('ورود به حساب کاربری');
        $response->assertSee('ورود با کد تایید');
        $response->assertSee('ورود با رمز عبور');
    }

    public function test_otp_login_view_can_be_rendered(): void
    {
        $response = $this->get(route('login.otp.index'));

        $response->assertStatus(200);
        $response->assertViewIs('User::Front.auth.login-otp');
        $response->assertSee('ورود با کد تایید');
    }

    public function test_register_view_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertViewIs('User::Front.auth.register');
        $response->assertSee('ثبت نام');
        $response->assertSee('ایمیل');
        $response->assertSee('نام کاربری');
        $response->assertSee('موبایل');
    }

    public function test_mobile_register_view_can_be_rendered(): void
    {
        $response = $this->get(route('register.mobile.index'));

        $response->assertStatus(200);
        $response->assertViewIs('User::Front.auth.register-mobile');
        $response->assertSee('ثبت نام با موبایل');
    }

    public function test_reset_password_view_can_be_rendered(): void
    {
        $response = $this->get(route('password.reset.index'));

        $response->assertStatus(200);
        $response->assertViewIs('User::Front.auth.reset-password');
        $response->assertSee('بازیابی رمز عبور');
    }

    public function test_verify_otp_view_requires_session(): void
    {
        $response = $this->get(route('login.otp.verify'));

        $response->assertRedirect(route('login.otp.index'));
        $response->assertSessionHas('error');
    }

    public function test_verify_otp_view_can_be_rendered_with_session(): void
    {
        session(['login_mobile' => '9123456789']);

        $response = $this->get(route('login.otp.verify'));

        $response->assertStatus(200);
        $response->assertViewIs('User::Front.auth.verify-otp');
        $response->assertSee('تأیید کد یک‌بار مصرف');
    }
}

