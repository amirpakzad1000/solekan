<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\DTOs;

final class AuthResultDTO
{
    public function __construct(
        public readonly bool $success,
        public readonly ?UserIdentityDTO $user,
        public readonly string $message,
        public readonly ?string $token = null
    ) {
    }

    public static function success(UserIdentityDTO $user, string $message = '', ?string $token = null): self
    {
        return new self(
            success: true,
            user: $user,
            message: $message,
            token: $token
        );
    }

    public static function failure(string $message): self
    {
        return new self(
            success: false,
            user: null,
            message: $message
        );
    }
}
