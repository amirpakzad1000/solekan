<?php

namespace Studiobarg\Article\Domain\ValueObjects;

final class Locale
{
    private const SUPPORTED = ['fa', 'en', 'ar'];

    public function __construct(
        public readonly string $value
    )
    {
        if (!in_array($value, self::SUPPORTED, true)) {
            throw new \InvalidArgumentException("Unsupported locale: {$value}");
        }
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
