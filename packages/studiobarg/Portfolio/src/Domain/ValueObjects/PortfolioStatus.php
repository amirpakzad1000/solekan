<?php

namespace Studiobarg\Portfolio\Domain\ValueObjects;

class PortfolioStatus
{
    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';

    private static array $valid = [
        self::ACTIVE,
        self::INACTIVE,
    ];

    private function __construct(
        private string $value
    ) {
        if (!in_array($value, self::$valid, true)) {
            throw new \InvalidArgumentException("Invalid portfolio status: {$value}. Allowed values are: active, inactive.");
        }
    }

    public static function active(): self
    {
        return new self(self::ACTIVE);
    }

    public static function inactive(): self
    {
        return new self(self::INACTIVE);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toggle(): self
    {
        return $this->value === self::ACTIVE
            ? new self(self::INACTIVE)
            : new self(self::ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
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
