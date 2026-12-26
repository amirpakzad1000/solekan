<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Email Value Object
 * 
 * Strict Domain Value Object representing a user email address.
 * Enforces RFC-compliant validation, length bounds, and lowercase normalization.
 */
final class Email implements Stringable
{
    public const MIN_LENGTH = 5;
    public const MAX_LENGTH = 254;

    private string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);
        $this->validate($trimmed);
        $this->value = strtolower($trimmed);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(Email|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : strtolower(trim($other));
        return $this->value === $otherValue;
    }

    public function domain(): string
    {
        return substr(strrchr($this->value, '@') ?: '', 1);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function validate(string $value): void
    {
        if ($value === '') {
            throw new InvalidArgumentException('Email address cannot be empty.');
        }

        $length = strlen($value);
        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'Email address must be between %d and %d characters.',
                self::MIN_LENGTH,
                self::MAX_LENGTH
            ));
        }

        // Prevent header injection / control characters
        if (preg_match('/[\r\n\t\0]/', $value)) {
            throw new InvalidArgumentException('Email address contains invalid control characters.');
        }

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid email address.', $value));
        }
    }
}
