<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Application\Contracts\UserRegistrationServiceInterface;
use Studiobarg\User\Application\DTOs\AuthResultDTO;
use Studiobarg\User\Application\DTOs\UserIdentityDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

class RegisterUserWithMobileService
{
    public function __construct(
        private readonly UserRegistrationServiceInterface $registerUserService,
        private readonly VerifyOtpService $verifyOtpService,
        private readonly UserRepositoryInterface $userRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly FrameworkAuthEventDispatcherInterface $frameworkEventDispatcher
    ) {}

    public function execute(Mobile $mobile, string $name, string $otp): AuthResultDTO
    {
        $verifyResult = $this->verifyOtpService->execute($mobile, $otp, 'register');

        if (!$verifyResult['success']) {
            return AuthResultDTO::failure($verifyResult['message']);
        }

        $existingUser = $this->userRepository->findByMobile($mobile);

        if ($existingUser) {
            return AuthResultDTO::failure('این شماره موبایل قبلاً ثبت شده است.');
        }

        $user = $this->registerUserService->registerByMobile($mobile, $name);
        
        $domainUser = $this->userRepository->findByMobile($mobile);
        $userDto = UserIdentityDTO::fromDomain($domainUser);

        $this->frameworkEventDispatcher->dispatchRegistered($userDto->id);

        return AuthResultDTO::success($userDto, 'ثبت‌نام با موفقیت انجام شد.');
    }
}

