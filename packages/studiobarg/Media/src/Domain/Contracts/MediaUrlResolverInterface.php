<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Contracts;

/**
 * Resolves public-facing URLs for stored media.
 * Decouples URL generation from the underlying storage driver (Spatie, S3, CDN).
 * Application and presentation layers depend on this — never on Spatie getUrl().
 */
interface MediaUrlResolverInterface
{
    /**
     * Resolve the URL for a media item.
     * Pass an empty string for the original (un-converted) URL.
     */
    public function resolve(string $mediaId, string $conversion = ''): string;

    /**
     * Resolve a time-limited signed URL (CDN pre-signed or storage temp URL).
     */
    public function resolveTemporary(string $mediaId, int $ttlSeconds = 3600): string;

    /**
     * Resolve the best available conversion URL for public display.
     * Falls back through the conversion order: preferred → list → preview → placeholder.
     * Never returns the original file URL for public contexts.
     */
    public function resolvePublic(string $mediaId, string $preferredConversion = 'public'): string;

    /**
     * Resolve the optimized WebP URL for a media item.
     * Enforces next-gen WebP format with clean fallback.
     */
    public function resolveWebp(string $mediaId, string $conversion = ''): string;
}
