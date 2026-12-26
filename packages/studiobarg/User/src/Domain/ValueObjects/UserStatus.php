<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;
use Studiobarg\User\Domain\Enums\UserStatus as UserStatusEnum;

/**
 * UserStatus Value Object
 * 
 * Domain Value Object representing user status.
 * Pure PHP implementation with zero infrastructure dependencies.
 */
final class UserStatus implements Stringable
{
    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const BAN = 'ban';

    public const VALID_STATUSES = [
        self::ACTIVE,
        self::INACTIVE,
        self::BAN,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = trim(strtolower($value));

        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(sprintf('Invalid user status: "%s". Allowed: %s', $value, implode(', ', self::VALID_STATUSES)));
        }

        $this->value = $normalized;
    }

    public static function active(): self
    {
        return new self(self::ACTIVE);
    }

    public static function inactive(): self
    {
        return new self(self::INACTIVE);
    }

    public static function banned(): self
    {
        return new self(self::BAN);
    }

    public static function fromEnum(UserStatusEnum $enum): self
    {
        return new self($enum->value);
    }

    public function toEnum(): UserStatusEnum
    {
        return UserStatusEnum::from($this->value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
    }

    public function isInactive(): bool
    {
        return $this->value === self::INACTIVE;
    }

    public function isBanned(): bool
    {
        return $this->value === self::BAN;
    }

    public function equals(UserStatus|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : trim(strtolower($other));
        return $this->value === $otherValue;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
