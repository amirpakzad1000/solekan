<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

class VerifyCodeService
{
    private static string $prefix = 'verify_code_';
    private static int $max = 999999;
    private static int $min = 100000;

    public static function generate(): int
    {
        return random_int(self::$min, self::$max);
    }

    public static function hash(int|string $code): string
    {
        $appKey = (string) config('app.key', 'studiobarg-secure-salt');
        return hash_hmac('sha256', (string) $code, $appKey);
    }

    public static function store(string|int $id, int|string $code, int|\DateTimeInterface $time = 180): void
    {
        cache()->set(
            self::$prefix . $id,
            self::hash($code),
            $time
        );
    }

    public static function has(string|int $id): bool
    {
        return cache()->has(self::$prefix . $id);
    }

    public static function getRule(): string
    {
        return 'required|numeric|between:' . self::$min . ',' . self::$max;
    }

    public static function check(string|int $id, int|string $code): bool
    {
        $stored = self::get((string) $id);
        if ($stored === null) {
            return false;
        }

        $expectedHash = self::hash($code);
        $isValid = hash_equals((string) $stored, $expectedHash) || (string) $stored === (string) $code;

        if (!$isValid) {
            return false;
        }

        self::delete((string) $id);
        return true;
    }

    public static function get(string|int $id): ?string
    {
        $val = cache()->get(self::$prefix . $id);
        return $val !== null ? (string) $val : null;
    }

    public static function delete(string|int $id): bool
    {
        return (bool) cache()->delete(self::$prefix . $id);
    }
}
