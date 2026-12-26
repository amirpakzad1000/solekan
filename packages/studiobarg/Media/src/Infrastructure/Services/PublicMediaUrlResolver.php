<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Services;

use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Resolves public-facing media URLs using conversions only (never original).
 * Polymorphic implementation decoupled from concrete entity modules.
 */
final class PublicMediaUrlResolver implements PublicMediaUrlResolverInterface
{
    /** @var string[] Preferred conversion order for public context */
    private const PUBLIC_CONVERSION_ORDER = ['public', 'list', 'preview'];

    /** Default placeholder when config is unavailable (e.g. unit tests without Laravel) */
    private const DEFAULT_PLACEHOLDER = '/front/img/all-images/single-img1.png';

    public function resolve(Media $media, string $preferredConversion = 'public'): string
    {
        $order = $preferredConversion === 'public'
            ? self::PUBLIC_CONVERSION_ORDER
            : array_unique(array_merge([$preferredConversion], self::PUBLIC_CONVERSION_ORDER));

        foreach ($order as $name) {
            if ($name === '' || $name === 'original') {
                continue;
            }
            if ($media->hasGeneratedConversion($name)) {
                return $media->getUrl($name);
            }
        }

        // Automated WebP conversion fallback
        if ($media instanceof \Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel) {
            $webpUrl = $media->getWebpUrl($preferredConversion);
            if ($webpUrl !== '' && $webpUrl !== $media->getUrl()) {
                return $webpUrl;
            }
        }

        return $this->getPlaceholderUrl();
    }

    /**
     * Polymorphic URL resolution for any model.
     * Supports passing a single collection name or an ordered array of fallback collections.
     */
    public function resolveForModel(?object $model, string|array $collection = 'default', string $preferredConversion = 'public'): ?string
    {
        if ($model === null || (!method_exists($model, 'getFirstMedia') && !is_callable([$model, 'getFirstMedia']))) {
            return null;
        }

        $collections = is_array($collection) ? $collection : [$collection];

        foreach ($collections as $col) {
            try {
                $media = $model->getFirstMedia($col);
            } catch (\Throwable) {
                continue;
            }
            if ($media instanceof Media) {
                $url = $this->resolve($media, $preferredConversion);
                if ($url !== $this->getPlaceholderUrl()) {
                    return $url;
                }
            }
        }

        return null;
    }

    /**
     * Get placeholder URL.
     */
    private function getPlaceholderUrl(): string
    {
        try {
            if (function_exists('config')) {
                $url = config('media.placeholder_url', self::DEFAULT_PLACEHOLDER);
                return (string) $url;
            }
        } catch (\Throwable $e) {
            // Container/config not available
        }
        return self::DEFAULT_PLACEHOLDER;
    }
}
