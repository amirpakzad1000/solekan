<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\ValueObjects;

use InvalidArgumentException;

final class DeliveryStatus
{
    public const SENT = 'sent';
    public const DELIVERED = 'delivered';
    public const FAILED = 'failed';

    private const VALID = [
        self::SENT,
        self::DELIVERED,
        self::FAILED,
    ];

    private function __construct(
        private readonly string $value
    ) {
        if (! in_array($value, self::VALID, true)) {
            throw new InvalidArgumentException("Invalid delivery status: {$value}");
        }
    }

    public static function sent(): self
    {
        return new self(self::SENT);
    }

    public static function delivered(): self
    {
        return new self(self::DELIVERED);
    }

    public static function failed(): self
    {
        return new self(self::FAILED);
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

    public function isSent(): bool
    {
        return $this->value === self::SENT;
    }

    public function isDelivered(): bool
    {
        return $this->value === self::DELIVERED;
    }

    public function isFailed(): bool
    {
        return $this->value === self::FAILED;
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
