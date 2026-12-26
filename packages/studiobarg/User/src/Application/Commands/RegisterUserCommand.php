<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Commands;

/**
 * Command: Register User
 * 
 * Represents the intent to register a new user in the system.
 */
final class RegisterUserCommand
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $mobile = null,
        public readonly ?string $username = null,
        public readonly string $password = '',
        public readonly ?string $ipAddress = null
    ) {
    }
}
