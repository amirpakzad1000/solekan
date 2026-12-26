<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Services;

use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;

/**
 * Enterprise CDN Media URL Resolver (Decorator Pattern)
 *
 * Wraps any concrete MediaUrlResolverInterface (e.g. SpatieUrlResolver) and rewrites
 * the domain of all public-facing and conversion URLs to the configured CDN endpoint
 * (e.g. ArvanCloud, Cloudflare, AWS CloudFront).
 *
 * Offloads asset bandwidth from application servers and enables edge caching.
 */
final class CdnMediaUrlResolver implements MediaUrlResolverInterface
{
    public function __construct(
        private readonly MediaUrlResolverInterface $inner,
        private readonly ?string                   $cdnUrl = null,
    ) {}

    public function resolve(string $mediaId, string $conversion = ''): string
    {
        $rawUrl = $this->inner->resolve($mediaId, $conversion);

        return $this->rewriteToCdn($rawUrl);
    }

    public function resolveTemporary(string $mediaId, int $ttlSeconds = 3600): string
    {
        // Signed URLs may include the original host in their signature (e.g. S3).
        return $this->inner->resolveTemporary($mediaId, $ttlSeconds);
    }

    public function resolvePublic(string $mediaId, string $preferredConversion = 'public'): string
    {
        $rawUrl = $this->inner->resolvePublic($mediaId, $preferredConversion);

        return $this->rewriteToCdn($rawUrl);
    }

    public function resolveWebp(string $mediaId, string $conversion = ''): string
    {
        $rawUrl = $this->inner->resolveWebp($mediaId, $conversion);

        return $this->rewriteToCdn($rawUrl);
    }

    /**
     * Rewrite standard storage / application URL to the configured CDN origin.
     */
    public function rewriteToCdn(string $url): string
    {
        $configuredCdn = $this->getCdnUrl();

        if (empty($configuredCdn) || empty($url)) {
            return $url;
        }

        // Do not touch inline data URLs
        if (str_starts_with($url, 'data:')) {
            return $url;
        }

        $cdnBase = rtrim((string) $configuredCdn, '/');
        $parsed = parse_url($url);

        if ($parsed === false) {
            return $url;
        }

        // If the URL already begins with the CDN base, avoid double rewrite
        if (str_starts_with($url, $cdnBase)) {
            return $url;
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        $fragment = isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '';

        // Ensure path starts with a single forward slash
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return $cdnBase . $path . $query . $fragment;
    }

    /**
     * Get the configured CDN URL base.
     */
    public function getCdnUrl(): ?string
    {
        if ($this->cdnUrl !== null) {
            return $this->cdnUrl;
        }

        try {
            if (function_exists('config') && function_exists('app') && app()->bound('config')) {
                return config('media.cdn_url');
            }
        } catch (\Throwable) {
            // Container/config not available
        }

        return null;
    }
}
