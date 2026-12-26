<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\DTOs;

use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Domain\ValueObjects\UserId;

/**
 * Data Transfer Object: Register User
 */
final class RegisterUserDTO
{
    public function __construct(
        public readonly string $name,
        public readonly Email $email,
        public readonly ?Mobile $mobile,
        public readonly ?Username $username,
        public readonly string $passwordHash,
        public readonly ?UserId $userId = null
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            email: new Email($data['email']),
            mobile: isset($data['mobile']) ? new Mobile($data['mobile']) : null,
            username: isset($data['username']) ? new Username($data['username']) : null,
            passwordHash: $data['password_hash'],
            userId: isset($data['user_id']) ? new UserId($data['user_id']) : null
        );
    }
}

