<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Traits;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Unit;
use Spatie\Image\Enums\Fit;

/**
 * Standardized media conversions for all models.
 * 
 * This trait provides 4 standard conversions:
 * - thumb:   150x150 WebP q:72 (admin grids, thumbnails)
 * - list:    370x320 WebP q:80 (cards, listings)
 * - preview: 600x600 WebP q:80 (admin preview, modals)
 * - public:  1200x1200 WebP q:82 (public detail pages, with optional watermark)
 * 
 * Usage:
 * ```php
 * use HasStandardMediaConversions;
 * 
 * public function registerMediaConversions(Media $media = null): void
 * {
 *     $this->registerStandardConversions(
 *         collections: ['featured_image', 'images'],
 *         applyWatermark: true  // for Property/Article
 *     );
 * }
 * ```
 */
trait HasStandardMediaConversions
{
    /**
     * Register all standard conversions with automated WebP format enforcement.
     *
     * @param array<string> $collections Collections to apply conversions to (e.g., ['featured_image', 'images'])
     * @param bool $applyWatermark Whether to apply watermark to 'public' conversion (Property/Article: true, Others: false)
     * @return void
     */
    protected function registerStandardConversions(array $collections, bool $applyWatermark = false): void
    {
        $format = (string) config('media.conversions.default_format', 'webp');
        $variants = (array) config('media.conversions.variants', []);

        // 1. Full-Resolution WebP/AVIF conversion (no downscaling, optimal compression)
        $this->addMediaConversion('webp')
            ->format($format)
            ->quality((int) ($variants['original_webp']['quality'] ?? 85))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        // 2. Thumb: 150x150 (admin grids, thumbnail views)
        $this->addMediaConversion('thumb')
            ->width((int) ($variants['thumb']['width'] ?? 150))
            ->height((int) ($variants['thumb']['height'] ?? 150))
            ->sharpen((int) ($variants['thumb']['sharpen'] ?? 10))
            ->format((string) ($variants['thumb']['format'] ?? $format))
            ->quality((int) ($variants['thumb']['quality'] ?? 75))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        // 3. List: 370x320 (cards, listings)
        $this->addMediaConversion('list')
            ->width((int) ($variants['list']['width'] ?? 370))
            ->height((int) ($variants['list']['height'] ?? 320))
            ->sharpen((int) ($variants['list']['sharpen'] ?? 10))
            ->format((string) ($variants['list']['format'] ?? $format))
            ->quality((int) ($variants['list']['quality'] ?? 80))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        // 4. Preview: 600x600 (admin preview, modals)
        $this->addMediaConversion('preview')
            ->width((int) ($variants['preview']['width'] ?? 600))
            ->height((int) ($variants['preview']['height'] ?? 600))
            ->sharpen((int) ($variants['preview']['sharpen'] ?? 10))
            ->format((string) ($variants['preview']['format'] ?? $format))
            ->quality((int) ($variants['preview']['quality'] ?? 80))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        // 5. Public: 1200x1200 (public detail, optionally watermarked)
        $publicConversion = $this->addMediaConversion('public')
            ->width((int) ($variants['public']['width'] ?? 1200))
            ->height((int) ($variants['public']['height'] ?? 1200))
            ->sharpen((int) ($variants['public']['sharpen'] ?? 10))
            ->format((string) ($variants['public']['format'] ?? $format))
            ->quality((int) ($variants['public']['quality'] ?? 82))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        if ((bool) config('media.conversions.enable_avif', false)) {
            $this->addMediaConversion('avif')
                ->width((int) ($variants['public']['width'] ?? 1200))
                ->height((int) ($variants['public']['height'] ?? 1200))
                ->format('avif')
                ->quality((int) config('media.conversions.avif_quality', 75))
                ->nonOptimized()
                ->nonQueued()
                ->performOnCollections(...$collections);
        }

        // Apply watermark if requested
        if ($applyWatermark) {
            $this->applyWatermarkToConversion($publicConversion);
        }
    }

    /**
     * Register config-driven hero/card conversions.
     *
     * @deprecated Use registerConfiguredConversions() for generic config-driven host collections.
     */
    protected function registerPortfolioConversions(array $collections = ['featured_image_large', 'featured_image_small', 'gallery']): void
    {
        $format = (string) config('media.conversions.default_format', 'webp');
        $quality = (int) config('media.conversions.default_quality', 82);
        $presets = (array) config('media.conversions.custom_presets', []);

        $large = (array) ($presets['featured_large'] ?? ['width' => 850, 'height' => 500, 'collection' => 'featured_image_large']);
        $small = (array) ($presets['featured_small'] ?? ['width' => 410, 'height' => 500, 'collection' => 'featured_image_small']);

        $this->addMediaConversion('featured_large')
            ->width((int) ($large['width'] ?? 850))
            ->height((int) ($large['height'] ?? 500))
            ->sharpen(10)
            ->format($format)
            ->quality($quality)
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections((string) ($large['collection'] ?? 'featured_image_large'));

        $this->addMediaConversion('featured_small')
            ->width((int) ($small['width'] ?? 410))
            ->height((int) ($small['height'] ?? 500))
            ->sharpen(10)
            ->format($format)
            ->quality($quality)
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections((string) ($small['collection'] ?? 'featured_image_small'));

        $this->registerStandardConversions($collections);
    }

    /**
     * Apply watermark to a conversion using standard config.
     *
     * @param \Spatie\MediaLibrary\Conversions\Conversion $conversion
     * @return void
     */
    protected function applyWatermarkToConversion($conversion): void
    {
        $watermarkPath = config('media.watermark_path');
        
        if (!$watermarkPath || !is_file($watermarkPath)) {
            return;
        }

        $conversion->watermark(
            $watermarkPath,
            AlignPosition::BottomRight,
            config('media.watermark_padding', 24),
            config('media.watermark_padding', 24),
            Unit::Pixel,
            0,
            Unit::Pixel,
            0,
            Unit::Pixel,
            Fit::Contain,
            config('media.watermark_opacity', 50)
        );
    }

    /**
     * Register minimal conversions for models that don't need public watermarked images.
     * 
     * @param array<string> $collections
     * @return void
     */
    protected function registerMinimalConversions(array $collections): void
    {
        $format = (string) config('media.conversions.default_format', 'webp');
        $variants = (array) config('media.conversions.variants', []);

        // nonOptimized() avoids proc_open – required on shared hosting where proc_open is disabled
        // Thumb only (for User profile, Agency logo, etc.)
        $this->addMediaConversion('thumb')
            ->width((int) ($variants['thumb']['width'] ?? 150))
            ->height((int) ($variants['thumb']['height'] ?? 150))
            ->sharpen((int) ($variants['thumb']['sharpen'] ?? 10))
            ->format((string) ($variants['thumb']['format'] ?? $format))
            ->quality((int) ($variants['thumb']['quality'] ?? 72))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        // Preview for admin panel
        $this->addMediaConversion('preview')
            ->width((int) ($variants['preview']['width'] ?? 600))
            ->height((int) ($variants['preview']['height'] ?? 600))
            ->sharpen((int) ($variants['preview']['sharpen'] ?? 10))
            ->format((string) ($variants['preview']['format'] ?? $format))
            ->quality((int) ($variants['preview']['quality'] ?? 80))
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);
    }
}
