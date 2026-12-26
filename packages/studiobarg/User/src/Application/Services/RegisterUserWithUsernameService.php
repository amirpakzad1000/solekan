<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Application\Contracts\UserRegistrationServiceInterface;
use Studiobarg\User\Application\DTOs\AuthResultDTO;
use Studiobarg\User\Application\DTOs\UserIdentityDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Username;

class RegisterUserWithUsernameService
{
    public function __construct(
        private readonly UserRegistrationServiceInterface $registerUserService,
        private readonly UserRepositoryInterface $userRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly FrameworkAuthEventDispatcherInterface $frameworkEventDispatcher
    ) {}

    public function execute(Username $username, string $name, string $password): AuthResultDTO
    {
        $existingUser = $this->userRepository->findByUsername($username);

        if ($existingUser) {
            return AuthResultDTO::failure('این نام کاربری قبلاً ثبت شده است.');
        }

        $user = $this->registerUserService->registerByUsername($username, $name, $password);
        
        $domainUser = $this->userRepository->findByUsername($username);
        $userDto = UserIdentityDTO::fromDomain($domainUser);

        $this->frameworkEventDispatcher->dispatchRegistered($userDto->id);

        return AuthResultDTO::success($userDto, 'ثبت‌نام با موفقیت انجام شد.');
    }
}

