<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

/**
 * Send OTP For Register Use Case
 * 
 * Handles sending OTP for user registration.
 */
class SendOtpForRegisterService
{
    public function __construct(
        private readonly OtpAuthServiceInterface $otpAuthService,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Execute sending OTP for registration
     * 
     * @param Mobile $mobile Mobile value object
     * @return array ['success' => bool, 'message' => string]
     */
    public function execute(Mobile $mobile): array
    {
        $result = $this->otpAuthService->sendOtpForRegister($mobile);

        return [
            'success' => $result['success'],
            'message' => $result['message'],
        ];
    }
}

