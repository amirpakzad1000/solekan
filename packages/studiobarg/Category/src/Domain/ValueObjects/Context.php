<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\ValueObjects;

use InvalidArgumentException;

final class Context
{
    public const BLOG = 'blog';
    public const SERVICE = 'service';
    public const LANDING = 'landing';
    public const PORTFOLIO = 'portfolio';

    private function __construct(
        private readonly string $value
    ) {
        if ($value === '' || strlen($value) > 64 || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $value)) {
            throw new InvalidArgumentException(
                "Invalid category context value: '{$value}'. Must be 1-64 lowercase alphanumeric, dash, or underscore characters."
            );
        }
    }

    /**
     * Build a normalized lowercase Context from any valid string.
     */
    public static function fromString(string $value): self
    {
        return new self(self::normalize($value));
    }

    public static function normalize(string $value): string
    {
        return strtolower(trim($value));
    }

    public static function blog(): self
    {
        return new self(self::BLOG);
    }

    public static function service(): self
    {
        return new self(self::SERVICE);
    }

    public static function landing(): self
    {
        return new self(self::LANDING);
    }

    public static function portfolio(): self
    {
        return new self(self::PORTFOLIO);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
