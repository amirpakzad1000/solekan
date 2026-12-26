<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Tests\TestCase;

class VerifyOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_verification_succeeds_with_valid_code(): void
    {
        $mobile = '9123456789';
        $otp = OtpService::generate();
        
        OtpService::store($mobile, $otp, 'login');

        $isValid = OtpService::verify($mobile, $otp, 'login');

        $this->assertTrue($isValid);
        $this->assertFalse(Cache::has('otp_login_' . $mobile)); // OTP should be deleted after verification
    }

    public function test_otp_verification_fails_with_invalid_code(): void
    {
        $mobile = '9123456789';
        $otp = OtpService::generate();
        
        OtpService::store($mobile, $otp, 'login');

        $isValid = OtpService::verify($mobile, 999999, 'login');

        $this->assertFalse($isValid);
    }

    public function test_otp_verification_fails_with_expired_code(): void
    {
        $mobile = '9123456789';
        $otp = OtpService::generate();
        
        OtpService::store($mobile, $otp, 'login', 1); // 1 second expiry

        sleep(2); // Wait for expiry

        $isValid = OtpService::verify($mobile, $otp, 'login');

        $this->assertFalse($isValid);
    }

    public function test_otp_verification_fails_with_nonexistent_code(): void
    {
        $mobile = '9123456789';

        $isValid = OtpService::verify($mobile, 123456, 'login');

        $this->assertFalse($isValid);
    }

    public function test_otp_is_stored_in_database(): void
    {
        $user = User::factory()->create([
            'mobile' => '9123456789',
        ]);

        $otp = OtpService::generate();
        
        $otpLog = OtpService::storeInDatabase(
            mobile: '9123456789',
            otpCode: (string) $otp,
            type: 'login',
            userId: $user->id,
        );

        $this->assertDatabaseHas('otp_logs', [
            'mobile' => '9123456789',
            'otp_code' => OtpService::hashOtp((string) $otp),
            'type' => 'login',
            'status' => 'sent',
        ]);
    }
}





