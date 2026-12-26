<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\DTOs;

use Studiobarg\User\Domain\Entities\User as DomainUser;
use Studiobarg\User\Domain\Enums\UserStatus as UserStatusEnum;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\UserStatus;

/**
 * Data Transfer Object: User
 */
final class UserDTO
{
    public function __construct(
        public readonly UserId $id,
        public readonly string $name,
        public readonly Email $email,
        public readonly ?Mobile $mobile,
        public readonly ?Username $username,
        public readonly UserStatus|UserStatusEnum $status,
        public readonly bool $isActive,
        public readonly ?\DateTimeInterface $mobileVerifiedAt = null
    ) {
    }

    public static function fromDomain(DomainUser $user): self
    {
        return new self(
            id: $user->id(),
            name: $user->name(),
            email: $user->email(),
            mobile: $user->mobile(),
            username: $user->username(),
            status: $user->status(),
            isActive: $user->isActive(),
            mobileVerifiedAt: $user->mobileVerifiedAt()
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id->value(),
            'name' => $this->name,
            'email' => $this->email->value(),
            'mobile' => $this->mobile?->value(),
            'username' => $this->username?->value(),
            'status' => $this->status instanceof UserStatusEnum ? $this->status->value : $this->status->value(),
            'is_active' => $this->isActive,
            'mobile_verified_at' => $this->mobileVerifiedAt?->format('Y-m-d H:i:s'),
        ];
    }
}
