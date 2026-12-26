<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * RoleName Value Object
 * 
 * Strict Domain Value Object representing a role name.
 * Prevents command/SQL/header injection, whitespace spoofing, and invalid state.
 */
final class RoleName implements Stringable
{
    public const MIN_LENGTH = 2;
    public const MAX_LENGTH = 100;

    /**
     * Regex allows alphanumeric characters, underscores, hyphens, and single spaces between words.
     * Rejects leading/trailing whitespace, multiple adjacent spaces, control characters, tabs, and newlines.
     */
    private const PATTERN = '/^[a-zA-Z0-9_\-]+(?: [a-zA-Z0-9_\-]+)*$/';

    private string $value;

    private function __construct(string $value)
    {
        $trimmed = trim($value);
        $this->validate($trimmed);
        $this->value = $trimmed;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Check if this role name corresponds to the Super Admin role.
     * Normalized case-insensitive check protects against collation-bypass attacks.
     */
    public function isSuperAdmin(): bool
    {
        $normalized = strtolower(trim($this->value));
        return $normalized === 'super admin'
            || $normalized === 'super_admin'
            || $normalized === 'super-admin'
            || $normalized === 'superadmin';
    }

    public function equals(RoleName|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : trim($other);
        return $this->value === $otherValue;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function validate(string $value): void
    {
        if ($value === '') {
            throw new InvalidArgumentException('Role name cannot be empty.');
        }

        $length = mb_strlen($value);
        if ($length < self::MIN_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Role name must be at least %d characters long.', self::MIN_LENGTH)
            );
        }

        if ($length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Role name cannot exceed %d characters.', self::MAX_LENGTH)
            );
        }

        if (!preg_match(self::PATTERN, $value)) {
            throw new InvalidArgumentException(
                'Role name can only contain letters, numbers, hyphens, underscores, and single spaces between words. Control characters, multiple spaces, and special symbols are prohibited.'
            );
        }
    }
}
