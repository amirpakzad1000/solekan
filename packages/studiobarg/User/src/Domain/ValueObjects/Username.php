<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Username Value Object (Immutable)
 * 
 * Strict Domain Value Object representing a system username.
 * Fortified against impersonation, reserved word collision, and injection attacks.
 */
final class Username implements Stringable
{
    public const MIN_LENGTH = 3;
    public const MAX_LENGTH = 30;

    /**
     * Reserved system usernames that cannot be claimed by regular users.
     */
    private const RESERVED_USERNAMES = [
        'admin',
        'superadmin',
        'super_admin',
        'super-admin',
        'root',
        'studiobarg',
        'administrator',
        'system',
        'api',
        'guest',
        'null',
        'undefined',
        'support',
        'security',
        'moderator',
    ];

    private readonly string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);
        $normalized = strtolower($trimmed);

        $this->validate($normalized);
        $this->value = $normalized;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(Username|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : strtolower(trim($other));
        return $this->value === $otherValue;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function validate(string $value): void
    {
        $length = strlen($value);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Username must be between %d and %d characters long.', self::MIN_LENGTH, self::MAX_LENGTH)
            );
        }

        // Must start and end with an alphanumeric character
        if (!preg_match('/^[a-z0-9]/', $value)) {
            throw new InvalidArgumentException('Username must start with an English letter or number.');
        }

        if (!preg_match('/[a-z0-9]$/', $value)) {
            throw new InvalidArgumentException('Username must end with an English letter or number.');
        }

        // Only allow alphanumeric, underscore, dot, and hyphen
        if (!preg_match('/^[a-z0-9_\-\.]+$/', $value)) {
            throw new InvalidArgumentException('Username can only contain English letters, numbers, underscores, hyphens, and dots.');
        }

        // Prevent consecutive symbols: .., __, --, or mixtures like ._
        if (preg_match('/[_\-\.]{2,}/', $value)) {
            throw new InvalidArgumentException('Username cannot contain consecutive special characters.');
        }

        // Prevent purely numeric usernames
        if (preg_match('/^\d+$/', $value)) {
            throw new InvalidArgumentException('Username cannot be only numbers.');
        }

        // Prevent reserved usernames
        if (in_array($value, self::RESERVED_USERNAMES, true)) {
            throw new InvalidArgumentException(
                sprintf('The username "%s" is reserved and cannot be used.', $value)
            );
        }
    }
}
