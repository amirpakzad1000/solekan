<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Services;

final class CanonicalDriftAnalyzer
{
    public function isSelfCanonical(string $canonical, string $expectedSelf, string $slug): bool
    {
        $normalizedCanonical = rtrim($canonical, '/');
        $normalizedExpected = rtrim($expectedSelf, '/');

        return $normalizedCanonical === $normalizedExpected ||
               str_contains($normalizedCanonical, '/' . ltrim($slug, '/'));
    }

    public function sameUrl(string $first, string $second): bool
    {
        $normalize = static function (string $url): ?array {
            $parts = parse_url($url);
            if (!$parts || !isset($parts['scheme'], $parts['host'])) {
                return null;
            }

            return [
                strtolower($parts['scheme']),
                strtolower($parts['host']),
                $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80),
                rtrim(rawurldecode($parts['path'] ?? '/'), '/') ?: '/',
                $parts['query'] ?? '',
                $parts['fragment'] ?? '',
            ];
        };

        $left = $normalize($first);
        return $left !== null && $left === $normalize($second);
    }

    public function calculateFallbackPercentage(int $fallbackCount, int $totalSampled): float
    {
        if ($totalSampled === 0) {
            return 0.0;
        }

        return round(($fallbackCount / $totalSampled) * 100, 2);
    }
}

