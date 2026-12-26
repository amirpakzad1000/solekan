<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\AuthManagerInterface;
use Studiobarg\User\Application\Contracts\ClockInterface;
use Studiobarg\User\Application\Contracts\UserLoginServiceInterface;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

class LoginWithOtpService
{
    public function __construct(
        private readonly UserLoginServiceInterface $loginService,
        private readonly VerifyOtpService $verifyOtpService,
        private readonly ClockInterface $clock
    ) {}

    public function execute(
        string $mobile,
        string $otp,
        string $guard = 'web',
        bool $remember = false
    ): array {
        $verifyResult = $this->verifyOtpService->execute(
            new Mobile($mobile),
            $otp,
            'login'
        );

        if (!$verifyResult['success']) {
            return [
                'success' => false,
                'user' => null,
                'message' => $verifyResult['message'],
            ];
        }

        $user = $this->loginService->getUserByMobile($mobile, $guard);

        if (!$user) {
            return [
                'success' => false,
                'user' => null,
                'message' => 'کاربری با این شماره موبایل یافت نشد.',
            ];
        }

        if (!$user->isActive()) {
            return [
                'success' => false,
                'user' => null,
                'message' => 'حساب کاربری شما غیرفعال است.',
            ];
        }

        if (!$user->isMobileVerified()) {
            $user->mobile_verified_at = $this->clock->now();
            $user->save();
        }

        return [
            'success' => true,
            'user' => $user,
            'message' => 'ورود با موفقیت انجام شد.',
        ];
    }
}

