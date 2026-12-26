<?php
// Studiobarg/Slug/Domain/ValueObjects/SlugValue.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\ValueObjects;

use InvalidArgumentException;

final class SlugValue
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);

        if (empty($trimmed)) {
            throw new InvalidArgumentException('Slug value cannot be empty.');
        }

        if (strlen($trimmed) > 255) {
            throw new InvalidArgumentException('Slug value cannot exceed 255 characters.');
        }

        if (! preg_match('/^[a-z0-9\-\/]+$/', $trimmed)) {
            throw new InvalidArgumentException(
                "Slug value contains invalid characters: [{$trimmed}]"
            );
        }

        $this->value = $trimmed;
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(SlugValue $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
