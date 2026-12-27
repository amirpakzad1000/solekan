<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\ValueObjects;

use InvalidArgumentException;

final class NotificationStatus
{
    public const PENDING = 'pending';
    public const QUEUED = 'queued';
    public const SENT = 'sent';
    public const FAILED = 'failed';
    public const READ = 'read';

    private const VALID = [
        self::PENDING,
        self::QUEUED,
        self::SENT,
        self::FAILED,
        self::READ,
    ];

    private function __construct(
        private readonly string $value
    ) {
        if (! in_array($value, self::VALID, true)) {
            throw new InvalidArgumentException("Invalid notification status: {$value}");
        }
    }

    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    public static function queued(): self
    {
        return new self(self::QUEUED);
    }

    public static function sent(): self
    {
        return new self(self::SENT);
    }

    public static function failed(): self
    {
        return new self(self::FAILED);
    }

    public static function read(): self
    {
        return new self(self::READ);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isQueued(): bool
    {
        return $this->value === self::QUEUED;
    }

    public function isSent(): bool
    {
        return $this->value === self::SENT;
    }

    public function isFailed(): bool
    {
        return $this->value === self::FAILED;
    }

    public function isRead(): bool
    {
        return $this->value === self::READ;
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this->value) {
            self::PENDING => in_array($next->value, [self::QUEUED, self::FAILED], true),
            self::QUEUED => in_array($next->value, [self::SENT, self::FAILED], true),
            self::SENT => in_array($next->value, [self::READ], true),
            self::FAILED => in_array($next->value, [self::PENDING, self::QUEUED], true),
            self::READ => false,
            default => false,
        };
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
