<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * User ID Value Object (Immutable)
 * 
 * Strict Domain Value Object representing a unique user identifier.
 * Enforces canonical UUID or ULID format, preventing SQL injection, path traversal,
 * or arbitrary invalid identifier formats.
 */
final class UserId implements Stringable
{
    private const UUID_PATTERN = '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/';
    private const ULID_PATTERN = '/^[0-9A-HJ-NP-Za-km-z]{26}$/';

    public function __construct(
        private readonly string $value
    ) {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException('User ID cannot be empty.');
        }

        if (!preg_match(self::UUID_PATTERN, $trimmed) && !preg_match(self::ULID_PATTERN, $trimmed)) {
            throw new InvalidArgumentException(
                sprintf('Invalid User ID "%s". Must be a valid UUID or ULID format.', $trimmed)
            );
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /**
     * Generate a new cryptographically secure UUID v4 identifier.
     */
    public static function generate(): self
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40); // set version to 0100
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80); // set bits 6-7 to 10

        $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));

        return new self($uuid);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(UserId|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : trim((string) $other);
        return strcasecmp($this->value, $otherValue) === 0;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
