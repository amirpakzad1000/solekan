<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

/**
 * Send OTP For Login Use Case
 * 
 * Handles sending OTP for login authentication.
 */
class SendOtpForLoginService
{
    public function __construct(
        private readonly OtpAuthServiceInterface $otpAuthService,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Execute sending OTP for login
     * 
     * @param Mobile $mobile Mobile value object
     * @return array ['success' => bool, 'message' => string]
     */
    public function execute(Mobile $mobile): array
    {
        $result = $this->otpAuthService->sendOtpForLogin($mobile);

        return [
            'success' => $result['success'],
            'message' => $result['message'],
        ];
    }
}

