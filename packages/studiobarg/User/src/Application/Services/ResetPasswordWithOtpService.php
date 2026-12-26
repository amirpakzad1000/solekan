<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;

class ResetPasswordWithOtpService
{
    public function __construct(
        private readonly VerifyOtpService $verifyOtpService,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function execute(Mobile $mobile, string $otp, string $newPassword): array
    {
        $verifyResult = $this->verifyOtpService->execute($mobile, $otp, 'reset_password');

        if (!$verifyResult['success']) {
            return [
                'success' => false,
                'message' => $verifyResult['message'],
            ];
        }

        $domainUser = $this->userRepository->findByMobile($mobile);

        if (!$domainUser) {
            return [
                'success' => false,
                'message' => 'کاربری با این شماره موبایل یافت نشد.',
            ];
        }

        $passwordVo = Password::fromRaw($newPassword);
        $domainUser->changePassword($passwordVo);
        $this->userRepository->save($domainUser);

        return [
            'success' => true,
            'message' => 'رمز عبور با موفقیت تغییر یافت.',
        ];
    }
}

