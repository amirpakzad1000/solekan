<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

/**
 * Send OTP For Password Reset Use Case
 * 
 * Handles sending OTP for password reset.
 */
class SendOtpForPasswordResetService
{
    public function __construct(
        private readonly OtpAuthServiceInterface $otpAuthService,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Execute sending OTP for password reset via mobile
     * 
     * @param Mobile $mobile Mobile value object
     * @return array ['success' => bool, 'message' => string]
     */
    public function execute(Mobile $mobile): array
    {
        $result = $this->otpAuthService->sendOtpForPasswordReset($mobile);

        return [
            'success' => $result['success'],
            'message' => $result['message'],
        ];
    }

    /**
     * Execute sending OTP for password reset via email
     * 
     * @param string $email Email address
     * @return array ['success' => bool, 'message' => string]
     */
    public function executeByEmail(string $email): array
    {
        $result = $this->otpAuthService->sendOtpForPasswordResetByEmail($email);

        return [
            'success' => $result['success'],
            'message' => $result['message'],
        ];
    }
}

