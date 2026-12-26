<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Application\Contracts\UserRegistrationServiceInterface;
use Studiobarg\User\Application\DTOs\AuthResultDTO;
use Studiobarg\User\Application\DTOs\UserIdentityDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Events\UserRegistered;
use Studiobarg\User\Domain\ValueObjects\Email;

class RegisterUserWithEmailService
{
    public function __construct(
        private readonly UserRegistrationServiceInterface $registerUserService,
        private readonly UserRepositoryInterface $userRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly FrameworkAuthEventDispatcherInterface $frameworkEventDispatcher
    ) {}

    public function execute(Email $email, string $name, string $password): AuthResultDTO
    {
        $existingUser = $this->userRepository->findByEmail($email);

        if ($existingUser) {
            return AuthResultDTO::failure('این ایمیل قبلاً ثبت شده است.');
        }

        $user = $this->registerUserService->registerByEmail($email, $name, $password);
        
        $domainUser = $this->userRepository->findByEmail($email);
        $userDto = UserIdentityDTO::fromDomain($domainUser);

        $this->frameworkEventDispatcher->dispatchRegistered($userDto->id);

        return AuthResultDTO::success($userDto, 'ثبت‌نام با موفقیت انجام شد.');
    }
}

