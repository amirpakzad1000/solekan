<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * RoleName Value Object for User Domain
 *
 * Immutable Value Object representing a role name assigned to a User.
 * Zero dependency on external modules; protects domain invariants.
 */
final class RoleName implements Stringable
{
    public const MIN_LENGTH = 2;
    public const MAX_LENGTH = 100;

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
        $otherValue = $other instanceof self ? $other->value : trim((string) $other);
        return strcasecmp($this->value, $otherValue) === 0;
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
                'Role name can only contain letters, numbers, hyphens, underscores, and single spaces between words.'
            );
        }
    }
}
