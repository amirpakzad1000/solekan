<?php

namespace Studiobarg\Service\Domain\ValueObjects;

class ServiceSlug
{
    private function __construct(
        private string $value
    ) {
        if (empty($value)) {
            throw new \InvalidArgumentException('Service slug cannot be empty');
        }

        if (!preg_match('/^[\pL\pN]+(?:-[\pL\pN]+)*$/u', $value)) {
            throw new \InvalidArgumentException('Invalid slug format. Slug must contain only lowercase letters, numbers, and hyphens.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(ServiceSlug $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

