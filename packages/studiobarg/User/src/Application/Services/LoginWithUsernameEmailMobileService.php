<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\UserLoginServiceInterface;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;

/**
 * Login With Username/Email/Mobile Use Case
 * 
 * Handles login with identifier (username/email/mobile) and password.
 */
class LoginWithUsernameEmailMobileService
{
    public function __construct(
        private readonly UserLoginServiceInterface $loginService,
        private readonly UserRepositoryInterface $userRepository
    ) {}

    /**
     * Execute login with identifier and password
     * 
     * @param string $identifier Email, mobile, or username
     * @param string $password Plain password
     * @param string $guard Guard name (default: 'web')
     * @param bool $remember Remember user
     * @return array ['success' => bool, 'user' => User|null, 'message' => string]
     */
    public function execute(
        string $identifier,
        string $password,
        string $guard = 'web',
        bool $remember = false
    ): array {
        return $this->loginService->loginWithIdentifier($identifier, $password, $guard, $remember);
    }
}

