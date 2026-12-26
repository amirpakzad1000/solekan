<?php

declare(strict_types=1);

use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;

/**
 * Global media helper functions.
 *
 * All functions resolve through MediaUrlResolverInterface or PublicMediaUrlResolverInterface.
 * Pure polymorphic design with zero coupling to concrete domain entities (Articles, Properties, etc.).
 */

if (!function_exists('media_url')) {
    /**
     * Resolve any conversion URL for a media ID.
     * Pass an empty string to get the original file URL.
     */
    function media_url(string $mediaId, string $conversion = ''): string
    {
        return app(MediaUrlResolverInterface::class)->resolve($mediaId, $conversion);
    }
}

if (!function_exists('media_public_url')) {
    /**
     * Resolve the best public-facing conversion URL for a media ID or legacy media model.
     * Never returns the original — safe for use on public frontend pages.
     *
     * @param string|object|null $mediaIdOrModel  A media ID string, or a legacy media model
     * @param string             $preferredConversion
     */
    function media_public_url(mixed $mediaIdOrModel, string $preferredConversion = 'public'): string
    {
        if ($mediaIdOrModel === null) {
            return (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
        }

        $id = is_object($mediaIdOrModel) ? (string) $mediaIdOrModel->id : (string) $mediaIdOrModel;

        return app(MediaUrlResolverInterface::class)->resolvePublic($id, $preferredConversion);
    }
}

if (!function_exists('media_temporary_url')) {
    /**
     * Resolve a time-limited signed URL (for private/protected files).
     */
    function media_temporary_url(string $mediaId, int $ttlSeconds = 3600): string
    {
        return app(MediaUrlResolverInterface::class)->resolveTemporary($mediaId, $ttlSeconds);
    }
}

if (!function_exists('media_public_url_for_model')) {
    /**
     * Generic polymorphic public URL resolution for any model with media.
     * Supports passing a single collection or an ordered array of fallback collections.
     *
     * Examples:
     *   media_public_url_for_model($user, 'avatar', 'thumb')
     *   media_public_url_for_model($article, ['thumbnail', 'banner'], 'list')
     *   media_public_url_for_model($property, ['featured_image', 'images'], 'public')
     *
     * @param object|null        $model               Model instance implementing HasMedia
     * @param string|array       $collection          Collection name or fallback array of collections
     * @param string             $preferredConversion Preferred conversion name (e.g. 'public', 'list', 'thumb')
     * @return string|null Resolved conversion URL or null if no media in collection(s)
     */
    function media_public_url_for_model(?object $model, string|array $collection = 'default', string $preferredConversion = 'public'): ?string
    {
        if ($model === null) {
            return null;
        }

        return app(PublicMediaUrlResolverInterface::class)
            ->resolveForModel($model, $collection, $preferredConversion);
    }
}

if (!function_exists('media_webp_url')) {
    /**
     * Resolve the optimized WebP URL for a media ID or MediaModel.
     * Enforces Next-Gen WebP rendering with automatic fallback.
     *
     * @param string|object|null $mediaIdOrModel Media ID or MediaModel instance
     * @param string $conversion Preferred conversion (e.g. 'public', 'list', 'thumb', 'preview', or '' for full WebP)
     * @return string
     */
    function media_webp_url(mixed $mediaIdOrModel, string $conversion = ''): string
    {
        if ($mediaIdOrModel === null) {
            return (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
        }

        if (is_object($mediaIdOrModel) && method_exists($mediaIdOrModel, 'getWebpUrl')) {
            return $mediaIdOrModel->getWebpUrl($conversion);
        }

        $id = is_object($mediaIdOrModel) ? (string) ($mediaIdOrModel->id ?? '') : (string) $mediaIdOrModel;
        if ($id === '') {
            return (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
        }

        return app(MediaUrlResolverInterface::class)->resolveWebp($id, $conversion);
    }
}
