<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\DTOs;

use Studiobarg\User\Domain\Entities\User;

final class UserIdentityDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $mobile,
        public readonly ?string $username,
        public readonly string $status,
        public readonly ?string $emailVerifiedAt,
        public readonly ?string $mobileVerifiedAt
    ) {
    }

    public static function fromDomain(User $user): self
    {
        return new self(
            id: $user->id()->value(),
            name: $user->name(),
            email: $user->email()->value(),
            mobile: $user->mobile()?->value(),
            username: $user->username()?->value(),
            status: $user->status()->value,
            emailVerifiedAt: $user->emailVerifiedAt()?->format('Y-m-d H:i:s'),
            mobileVerifiedAt: $user->mobileVerifiedAt()?->format('Y-m-d H:i:s')
        );
    }
}
