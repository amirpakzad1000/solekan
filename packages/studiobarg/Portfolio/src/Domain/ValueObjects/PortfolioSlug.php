<?php

namespace Studiobarg\Portfolio\Domain\ValueObjects;

class PortfolioSlug
{
    private function __construct(
        private string $value
    ) {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Portfolio slug cannot be empty');
        }

        if (mb_strlen($trimmed) > 500) {
            throw new \InvalidArgumentException('Portfolio slug cannot exceed 500 characters');
        }

        // Allow unicode letters, numbers, hyphens, underscores and slashes (for centralized localized slug paths)
        if (!preg_match('/^[\pL\pN\/\._-]+$/u', $trimmed)) {
            throw new \InvalidArgumentException('Invalid slug format. Slug must contain only Unicode letters, numbers, hyphens, and slashes.');
        }

        $this->value = $trimmed;
    }

    public static function fromString(?string $value): ?self
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(?PortfolioSlug $other): bool
    {
        return $other !== null && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
