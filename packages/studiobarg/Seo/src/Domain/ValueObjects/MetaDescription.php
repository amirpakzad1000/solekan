<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\ValueObjects;

final readonly class MetaDescription
{
    private const int MIN_LENGTH = 1;
    private const int MAX_LENGTH = 160;
    private const int RECOMMENDED_LENGTH = 155;

    public function __construct(
        private string $value
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        if (empty(trim($this->value))) {
            throw new \InvalidArgumentException('Meta description cannot be empty');
        }

        if (mb_strlen($this->value) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Meta description cannot exceed %d characters', self::MAX_LENGTH)
            );
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function length(): int
    {
        return mb_strlen($this->value);
    }

    public function isOptimal(): bool
    {
        return $this->length() >= self::MIN_LENGTH && $this->length() <= self::RECOMMENDED_LENGTH;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

