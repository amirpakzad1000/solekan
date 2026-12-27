<?php

declare(strict_types=1);

namespace Studiobarg\Page\Domain\ValueObjects;

use Illuminate\Support\Str;
use InvalidArgumentException;

class PageSlug
{
    private string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public static function fromTitle(string $title): self
    {
        return new self(Str::slug($title));
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(PageSlug $other): bool
    {
        return $this->value === $other->value;
    }

    private function validate(string $value): void
    {
        if (empty($value)) {
            throw new InvalidArgumentException('Page slug cannot be empty');
        }

        if (mb_strlen($value) > 255) {
            throw new InvalidArgumentException('Page slug cannot be longer than 255 characters');
        }

        // Validate slug format (alphanumeric, hyphens, underscores)
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $value)) {
            throw new InvalidArgumentException('Page slug has invalid format');
        }
    }
}

