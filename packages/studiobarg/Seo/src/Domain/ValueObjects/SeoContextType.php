<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Open/Closed SEO Context Value Object.
 *
 * Accepts any valid lowercase slug context identifier (`[a-z0-9_-]+`)
 * without coupling core domain logic to closed business-specific enums.
 */
final readonly class SeoContextType implements Stringable
{
    public string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));

        if ($normalized === '' || preg_match('/^[a-z0-9_-]+$/', $normalized) !== 1) {
            throw new InvalidArgumentException("Invalid SEO context type: [{$value}]. Expected lowercase [a-z0-9_-]+ slug.");
        }

        $this->value = $normalized;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public static function tryFrom(string $value): ?self
    {
        try {
            return new self($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function label(): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $this->value));
    }

    public function equals(self|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : strtolower(trim($other));

        return $this->value === $otherValue;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
