<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

/**
 * Verify OTP Use Case
 * 
 * Handles OTP verification for various purposes.
 */
class VerifyOtpService
{
    public function __construct(
        private readonly OtpAuthServiceInterface $otpAuthService,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Execute OTP verification
     * 
     * @param Mobile $mobile Mobile value object
     * @param string $otp OTP code
     * @param string $type OTP type (login, register, reset_password)
     * @return array ['success' => bool, 'message' => string]
     */
    public function execute(Mobile $mobile, string $otp, string $type): array
    {
        $result = $this->otpAuthService->verifyOtp($mobile, $otp, $type);

        return [
            'success' => $result['success'],
            'message' => $result['message'],
        ];
    }
}

