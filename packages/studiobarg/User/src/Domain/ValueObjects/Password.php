<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Password Value Object (Immutable)
 * 
 * Fortified domain security:
 * - Strict length (8-72 chars, guarding against Bcrypt truncation and DoS attacks)
 * - Complexity enforcement (uppercase, lowercase, number, special character)
 * - Plain text is immediately hashed and NEVER stored or exposed
 * - Masked in __debugInfo and __toString to prevent accidental log or trace leakage
 */
final class Password implements Stringable
{
    public const MIN_LENGTH = 8;
    public const MAX_LENGTH = 72; // Bcrypt limit

    private function __construct(
        private readonly string $hashedValue
    ) {
    }

    public static function fromHash(string $hashedValue): self
    {
        $trimmed = trim($hashedValue);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Password hash cannot be empty.');
        }

        // Validate hash format (standard bcrypt, argon2, or php password hash)
        $info = password_get_info($trimmed);
        if ($info['algo'] === 0 && !str_starts_with($trimmed, '$2y$') && !str_starts_with($trimmed, '$2a$') && !str_starts_with($trimmed, '$2b$')) {
            // Check fallback for minimum bcrypt length
            if (strlen($trimmed) < 60) {
                throw new InvalidArgumentException('Invalid password hash format.');
            }
        }

        return new self($trimmed);
    }

    public static function fromRaw(string $plainText): self
    {
        self::validateRaw($plainText);

        $hash = password_hash($plainText, PASSWORD_BCRYPT);
        if ($hash === false) {
            throw new \RuntimeException('Failed to generate password hash.');
        }

        return new self($hash);
    }

    public function hashedValue(): string
    {
        return $this->hashedValue;
    }

    public function verify(string $plainText): bool
    {
        return password_verify($plainText, $this->hashedValue);
    }

    public function needsRehash(int|string|null $algo = PASSWORD_BCRYPT, array $options = []): bool
    {
        return password_needs_rehash($this->hashedValue, $algo, $options);
    }

    public function __debugInfo(): array
    {
        return [
            'hashedValue' => '********',
        ];
    }

    public function __toString(): string
    {
        return '********';
    }

    private static function validateRaw(string $plainText): void
    {
        if (mb_strlen($plainText) < self::MIN_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Password must be at least %d characters long.', self::MIN_LENGTH)
            );
        }

        if (strlen($plainText) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Password cannot exceed %d bytes (Bcrypt limitation).', self::MAX_LENGTH)
            );
        }

        if (!preg_match('/[A-Z]/', $plainText)) {
            throw new InvalidArgumentException('Password must contain at least one uppercase letter.');
        }

        if (!preg_match('/[a-z]/', $plainText)) {
            throw new InvalidArgumentException('Password must contain at least one lowercase letter.');
        }

        if (!preg_match('/[0-9]/', $plainText)) {
            throw new InvalidArgumentException('Password must contain at least one number.');
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $plainText)) {
            throw new InvalidArgumentException('Password must contain at least one special character.');
        }
    }
}
