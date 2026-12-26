<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\ValueObjects;

use InvalidArgumentException;

final class SlugLocale
{
    private readonly string $value;

    private const DEFAULT_SUPPORTED = ['fa', 'en'];

    /**
     * @param list<string>|null $supportedLocales
     */
    public function __construct(string $value, ?array $supportedLocales = null)
    {
        $supported = $supportedLocales ?? self::resolveSupportedLocales();

        if (!in_array($value, $supported, true)) {
            throw new InvalidArgumentException(
                "Locale [{$value}] is not supported. Supported: " . implode(', ', $supported)
            );
        }

        $this->value = $value;
    }

    /**
     * @return list<string>
     */
    public static function resolveSupportedLocales(): array
    {
        try {
            if (function_exists('config')) {
                $configured = config('slug.locales');
                if (is_array($configured) && $configured !== []) {
                    return array_values(array_filter(array_map('strval', $configured)));
                }
            }
        } catch (\Throwable) {
        }

        return self::DEFAULT_SUPPORTED;
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function isPersian(): bool
    {
        return $this->value === 'fa';
    }

    public function equals(SlugLocale $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
