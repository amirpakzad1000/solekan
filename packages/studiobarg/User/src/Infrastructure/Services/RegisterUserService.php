<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Studiobarg\User\Application\Contracts\UserRegistrationServiceInterface;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

/**
 * Register User Service
 * 
 * Handles user registration operations.
 */
class RegisterUserService implements UserRegistrationServiceInterface
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Register user by mobile (OTP-based)
     * 
     * @param Mobile $mobile Mobile value object
     * @param string $name User name
     * @return User Created user
     */
    public function registerByMobile(Mobile $mobile, string $name): User
    {
        $user = $this->authService->registerViaMobile($mobile, $name);
        
        // Mark mobile as verified
        $user->mobile_verified_at = now();
        $user->save();

        return $user;
    }

    /**
     * Register user by email with password
     * 
     * @param Email $email Email value object
     * @param string $name User name
     * @param string $password Plain password
     * @return User Created user
     */
    public function registerByEmail(Email $email, string $name, string $password): User
    {
        return $this->authService->registerViaEmail($email, $name, $password);
    }

    /**
     * Register user by username with password
     * 
     * @param Username $username Username value object
     * @param string $name User name
     * @param string $password Plain password
     * @return User Created user
     */
    public function registerByUsername(Username $username, string $name, string $password): User
    {
        return $this->authService->registerViaUsername($username, $name, $password);
    }
}

