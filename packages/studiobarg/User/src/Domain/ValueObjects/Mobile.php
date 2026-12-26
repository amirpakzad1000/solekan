<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Mobile Value Object (Iranian Standard)
 * 
 * Strict Domain Value Object representing an Iranian mobile phone number.
 * Normalizes Persian/Arabic digits and country code prefixes (+98/0098) into
 * the canonical 09xxxxxxxxx 11-digit format.
 */
final class Mobile implements Stringable
{
    private const CANONICAL_PATTERN = '/^09[0-9]{9}$/';

    private string $value;

    public function __construct(string $value)
    {
        $normalized = $this->normalize($value);
        $this->validate($normalized);
        $this->value = $normalized;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(Mobile|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value : (new self($other))->value;
        return $this->value === $otherValue;
    }

    /**
     * Return safe masked mobile for logs and public displays (e.g., 0912***6789).
     */
    public function getMasked(): string
    {
        return substr($this->value, 0, 4) . '***' . substr($this->value, 7);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function normalize(string $value): string
    {
        // Convert Persian digits
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $clean = str_replace($persian, $english, $value);

        // Convert Arabic digits
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $clean = str_replace($arabic, $english, $clean);

        // Remove whitespace, dashes, and parentheses
        $clean = preg_replace('/[\s\-\(\)\.]/', '', $clean) ?? '';

        // Normalize country code (+98 or 0098 or 98) to 0
        if (str_starts_with($clean, '+98')) {
            $clean = '0' . substr($clean, 3);
        } elseif (str_starts_with($clean, '0098')) {
            $clean = '0' . substr($clean, 4);
        } elseif (str_starts_with($clean, '98') && strlen($clean) === 12) {
            $clean = '0' . substr($clean, 2);
        } elseif (str_starts_with($clean, '9') && strlen($clean) === 10) {
            $clean = '0' . $clean;
        }

        return $clean;
    }

    private function validate(string $value): void
    {
        if ($value === '') {
            throw new InvalidArgumentException('Mobile number cannot be empty.');
        }

        if (!preg_match(self::CANONICAL_PATTERN, $value)) {
            throw new InvalidArgumentException(sprintf(
                '"%s" is not a valid Iranian mobile number. Must be in the format 09xxxxxxxxx (11 digits).',
                $value
            ));
        }
    }
}
