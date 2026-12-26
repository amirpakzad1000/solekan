<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\DTOs;

use Studiobarg\User\Domain\Entities\User;

final class UserResponseDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $status,
        public readonly ?string $mobile = null,
        public readonly ?string $createdAt = null
    ) {
    }

    public static function fromDomain(User $user): self
    {
        return new self(
            id: $user->id()->value(),
            name: $user->name(),
            email: $user->email()->value(),
            status: $user->status()->value,
            mobile: $user->mobile()?->value(),
            createdAt: $user->createdAt()?->format('Y-m-d H:i:s')
        );
    }
}

