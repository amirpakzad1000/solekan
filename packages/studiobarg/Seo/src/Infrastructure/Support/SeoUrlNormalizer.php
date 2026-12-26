<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Support;

final class SeoUrlNormalizer
{
    public static function normalizeSeoImageUrl(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;
        if ($value === null || $value === '') {
            return null;
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        $base = rtrim((string) config('app.url'), '/');

        return $base . '/storage/' . ltrim($value, '/');
    }

    /**
     * Validate redirect target to prevent open-redirect vulnerabilities.
     * Allows relative internal paths (/foo) or same-host http/https URLs.
     */
    public static function isSafeRedirectTarget(?string $url, ?string $appHost = null): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\r\n\0]/', $trimmed)) {
            return false;
        }

        // Relative path starting with a single slash (rejects scheme-relative //evil.com)
        if (str_starts_with($trimmed, '/')) {
            return !str_starts_with($trimmed, '//') && !str_starts_with($trimmed, '/\\');
        }

        if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $allowedSchemes = (array) config('seo.redirects.allowed_schemes', ['http', 'https']);
        if (!in_array($scheme, $allowedSchemes, true)) {
            return false;
        }

        $targetHost = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
        if ($targetHost === '') {
            return false;
        }

        $expectedHost = $appHost !== null
            ? strtolower($appHost)
            : strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST));

        if ($expectedHost === '') {
            return false;
        }

        return $targetHost === $expectedHost;
    }
}
