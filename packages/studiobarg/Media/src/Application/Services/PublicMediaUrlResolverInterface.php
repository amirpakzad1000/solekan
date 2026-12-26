<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Services;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Resolves public-facing media URLs using conversions only (never original).
 * 
 * Polymorphic contract: completely decoupled from domain entities (Article, Property, User, etc.).
 * The Media module maintains zero knowledge of external domain models.
 */
interface PublicMediaUrlResolverInterface
{
    /**
     * Preferred conversion order for public context: public → list → preview.
     * Never returns original URL.
     *
     * @param Media $media Spatie Media model
     * @param string $preferredConversion First conversion to try (default: public)
     * @return string URL of best available conversion, or placeholder if none
     */
    public function resolve(Media $media, string $preferredConversion = 'public'): string;

    /**
     * Resolve public conversion URL polymorphically for any model.
     * Supports passing a single collection string or an ordered array of fallback collections.
     *
     * @param object|null $model Model with HasMedia (getFirstMedia, getUrl)
     * @param string|array $collection Collection name or ordered fallback array of collections
     * @param string $preferredConversion First conversion to try (default: public)
     * @return string|null Resolved conversion URL or null if no media in collection(s)
     */
    public function resolveForModel(?object $model, string|array $collection = 'default', string $preferredConversion = 'public'): ?string;
}
