<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * GuardName Value Object
 * 
 * Strict Domain Value Object representing authentication guard names.
 * Prevents invalid state, injection, and arbitrary guard values.
 */
final class GuardName implements Stringable
{
    public const DEFAULT_GUARD = 'web';
    public const MIN_LENGTH = 2;
    public const MAX_LENGTH = 50;

    /**
     * Guard name pattern: alphanumeric, hyphens, and underscores only.
     */
    private const PATTERN = '/^[a-zA-Z0-9_\-]+$/';

    private const KNOWN_GUARDS = ['web', 'api', 'sanctum'];

    private string $value;

    private function __construct(string $value)
    {
        $trimmed = trim($value);
        $this->validate($trimmed);
        $this->value = strtolower($trimmed);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public static function default(): self
    {
        return new self(self::DEFAULT_GUARD);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isWeb(): bool
    {
        return $this->value === 'web';
    }

    public function isApi(): bool
    {
        return $this->value === 'api';
    }

    public function equals(GuardName|string $other): bool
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
        if ($value === '') {
            throw new InvalidArgumentException('Guard name cannot be empty.');
        }

        $length = strlen($value);
        if ($length < self::MIN_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Guard name must be at least %d characters long.', self::MIN_LENGTH)
            );
        }

        if ($length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Guard name cannot exceed %d characters.', self::MAX_LENGTH)
            );
        }

        if (!preg_match(self::PATTERN, $value)) {
            throw new InvalidArgumentException(
                'Guard name can only contain letters, numbers, hyphens, and underscores.'
            );
        }
    }
}
