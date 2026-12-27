<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\ValueObjects;

use InvalidArgumentException;

/**
 * Value Object representing a delivery channel.
 * Implements the Open-Closed Principle (OCP) by allowing custom channels
 * to be registered dynamically at runtime without modifying this class.
 */
final class NotificationChannel
{
    public const DATABASE = 'database';
    public const EMAIL = 'email';
    public const SMS = 'sms';

    /** @var list<string> */
    private const BUILT_IN = [
        self::DATABASE,
        self::EMAIL,
        self::SMS,
    ];

    /** @var array<string, bool> */
    private static array $customChannels = [];

    private readonly string $value;

    private function __construct(string $value)
    {
        $normalized = strtolower(trim($value));

        if (! self::isValid($normalized)) {
            throw new InvalidArgumentException("Invalid notification channel: {$value}");
        }

        $this->value = $normalized;
    }

    public static function registerCustomChannel(string $channel): void
    {
        $normalized = strtolower(trim($channel));
        if (preg_match('/^[a-z0-9_-]{2,32}$/', $normalized)) {
            self::$customChannels[$normalized] = true;
        }
    }

    public static function resetCustomChannels(): void
    {
        self::$customChannels = [];
    }

    public static function isValid(string $channel): bool
    {
        if (in_array($channel, self::BUILT_IN, true)) {
            return true;
        }

        if (isset(self::$customChannels[$channel])) {
            return true;
        }

        return (bool) preg_match('/^[a-z0-9_-]{2,32}$/', $channel);
    }

    public static function database(): self
    {
        return new self(self::DATABASE);
    }

    public static function email(): self
    {
        return new self(self::EMAIL);
    }

    public static function sms(): self
    {
        return new self(self::SMS);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /** @return list<string> */
    public static function all(): array
    {
        $channels = array_unique(array_merge(self::BUILT_IN, array_keys(self::$customChannels)));
        return array_values($channels);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isDatabase(): bool
    {
        return $this->value === self::DATABASE;
    }

    public function isEmail(): bool
    {
        return $this->value === self::EMAIL;
    }

    public function isSms(): bool
    {
        return $this->value === self::SMS;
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
