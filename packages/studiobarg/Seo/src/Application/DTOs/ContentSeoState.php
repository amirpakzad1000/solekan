<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class ContentSeoState
{
    public function __construct(
        public string $modelId,
        public string $locale,
        public string $slug,
        public ?string $selfUrl,
        public ?string $canonicalUrl,
        public string $robots,
        public bool $public,
        public ?string $lastModified,
        public ?string $metaTitle = null,
        public ?string $metaDescription = null,
        public ?array $schema = null,
        public ?string $image = null,
    ) {
    }

    public function shouldIndex(): bool
    {
        return $this->public && $this->selfUrl !== null
            && !in_array('noindex', array_map('trim', explode(',', strtolower($this->robots))), true)
            && !in_array('none', array_map('trim', explode(',', strtolower($this->robots))), true);
    }

    public function shouldIncludeInSitemap(): bool
    {
        return $this->shouldIndex() && self::sameUrl($this->canonicalUrl, $this->selfUrl);
    }

    public static function sameUrl(?string $first, ?string $second): bool
    {
        if (!$first || !$second) {
            return false;
        }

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
}
