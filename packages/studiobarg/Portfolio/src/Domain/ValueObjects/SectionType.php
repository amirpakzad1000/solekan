<?php

namespace Studiobarg\Portfolio\Domain\ValueObjects;

use Studiobarg\Portfolio\Domain\Exceptions\InvalidSectionTypeException;

class SectionType
{
    private const ALLOWED = ['text', 'image', 'video', 'gallery', 'quote', 'features'];

    private function __construct(
        private string $value
    ) {
        if (!in_array($value, self::ALLOWED, true)) {
            throw new InvalidSectionTypeException($value, self::ALLOWED);
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public static function allowedTypes(): array
    {
        return self::ALLOWED;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(SectionType $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
