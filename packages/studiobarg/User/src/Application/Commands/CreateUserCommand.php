<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Commands;

final class CreateUserCommand
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly ?string $mobile = null,
        public readonly ?string $username = null,
        public readonly array $roles = []
    ) {
    }
}
