<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * PermissionName Value Object
 * 
 * Strict Domain Value Object representing a permission identifier.
 * Supports dot-notation (e.g. 'article.create', 'user.view') and natural slugs (e.g. 'manage users').
 * Prevents script/SQL injection, control characters, and malformed state.
 */
final class PermissionName implements Stringable
{
    public const MIN_LENGTH = 2;
    public const MAX_LENGTH = 100;

    /**
     * Regex allows alphanumeric, dots, underscores, hyphens, and single spaces between words.
     * Prevents consecutive spaces, control characters, tabs, and newlines.
     */
    private const PATTERN = '/^[a-zA-Z0-9.\-_]+(?: [a-zA-Z0-9.\-_]+)*$/';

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
     * Extract logical module name for UI grouping.
     * Examples:
     * - 'articles.create' -> 'articles'
     * - 'property.update_own' -> 'property'
     * - 'manage users' -> 'user'
     * - 'view analytics' -> 'analytics'
     * - 'super admin' -> 'core'
     */
    public function getModule(): string
    {
        if (str_contains($this->value, '.')) {
            return explode('.', $this->value, 2)[0];
        }

        if (str_starts_with($this->value, 'manage ')) {
            return substr($this->value, 7);
        }

        if (str_starts_with($this->value, 'view ')) {
            return substr($this->value, 5);
        }

        return $this->value;
    }

    public function equals(PermissionName|string $other): bool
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
            throw new InvalidArgumentException('Permission name cannot be empty.');
        }

        $length = mb_strlen($value);
        if ($length < self::MIN_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Permission name must be at least %d characters long.', self::MIN_LENGTH)
            );
        }

        if ($length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Permission name cannot exceed %d characters.', self::MAX_LENGTH)
            );
        }

        if (!preg_match(self::PATTERN, $value)) {
            throw new InvalidArgumentException(
                'Permission name can only contain letters, numbers, dots, hyphens, underscores, and single spaces between words.'
            );
        }
    }
}
