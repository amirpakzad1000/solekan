<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Commands;

/**
 * Command: Login User
 */
final class LoginUserCommand
{
    public function __construct(
        public readonly string $identifier, // email, mobile, or username
        public readonly string $password,
        public readonly bool $remember = false,
        public readonly string $guard = 'web'
    ) {
    }
}

