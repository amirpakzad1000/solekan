<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\ValueObjects;

use InvalidArgumentException;

final class TrackingEventType
{
    public const OPEN = 'open';
    public const CLICK = 'click';

    private const VALID = [
        self::OPEN,
        self::CLICK,
    ];

    private function __construct(
        private readonly string $value
    ) {
        if (! in_array($value, self::VALID, true)) {
            throw new InvalidArgumentException("Invalid tracking event type: {$value}");
        }
    }

    public static function open(): self
    {
        return new self(self::OPEN);
    }

    public static function click(): self
    {
        return new self(self::CLICK);
    }

    public static function fromString(string $value): self
    {
        return new self(strtolower(trim($value)));
    }

    /** @return list<string> */
    public static function all(): array
    {
        return self::VALID;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isOpen(): bool
    {
        return $this->value === self::OPEN;
    }

    public function isClick(): bool
    {
        return $this->value === self::CLICK;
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
