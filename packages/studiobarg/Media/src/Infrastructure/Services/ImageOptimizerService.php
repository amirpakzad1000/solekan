<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Services;

use Illuminate\Support\Facades\Log;
use Spatie\Image\Image;

/**
 * Enterprise Image Optimizer Service
 * 
 * Responsibilities:
 * 1. Deep EXIF sanitization: permanently strips all sensitive metadata (GPS, camera serials, timestamps).
 * 2. Next-Gen format generation: enforces generation of WebP and AVIF formats alongside the original file.
 * 3. Responsive dimension generation: creates optimized thumbnails and previews.
 */
class ImageOptimizerService
{
    /**
     * Default compression qualities
     */
    private const DEFAULT_JPEG_QUALITY = 85;
    private const DEFAULT_WEBP_QUALITY = 82;
    private const DEFAULT_AVIF_QUALITY = 75;

    /**
     * Strip all sensitive EXIF metadata (GPS locations, camera make/model, timestamps)
     * and re-save the image cleanly.
     * 
     * @param string $imagePath
     * @return bool
     */
    public function stripExif(string $imagePath): bool
    {
        if (!file_exists($imagePath) || !is_readable($imagePath)) {
            Log::warning('ImageOptimizerService::stripExif: File not found', ['path' => $imagePath]);
            return false;
        }

        $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
        if ($extension === 'svg') {
            // SVGs do not contain binary EXIF; sanitized via MediaValidator
            return true;
        }

        try {
            // Check if sensitive GPS or metadata exists prior to stripping for audit logging
            $hadGps = false;
            if (function_exists('exif_read_data') && in_array($extension, ['jpg', 'jpeg', 'tiff'], true)) {
                $exif = @exif_read_data($imagePath);
                if ($exif && (isset($exif['GPSLatitude']) || isset($exif['GPSLongitude']) || isset($exif['GPS']))) {
                    $hadGps = true;
                }
            }

            // Using GD/Spatie Image raster pipeline rebuilds the pixel buffer from scratch,
            // completely discarding all APP1, EXIF, GPS, and custom camera binary markers.
            $image = Image::load($imagePath);
            $image->optimize();
            $image->save($imagePath);

            if ($hadGps) {
                Log::info('ImageOptimizerService: Sensitive GPS coordinates successfully stripped from image', [
                    'path' => $imagePath,
                ]);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('ImageOptimizerService: Failed to strip EXIF data', [
                'path'  => $imagePath,
                'error' => $e->getMessage(),
            ]);

            // Fallback via pure GD raster copy if Spatie Image encountered an issue
            return $this->fallbackGdStrip($imagePath, $extension);
        }
    }

    /**
     * Enforce generation of Next-Gen image formats (WebP and AVIF) alongside the original file.
     * 
     * @param string $imagePath Physical path to original image
     * @param array $options Configuration options (e.g. webp_quality, avif_quality, output_dir)
     * @return array<string, string> Map of generated format => absolute file path
     */
    public function generateNextGenFormats(string $imagePath, array $options = []): array
    {
        if (!file_exists($imagePath)) {
            Log::warning('ImageOptimizerService::generateNextGenFormats: file missing', ['path' => $imagePath]);
            return [];
        }

        $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
        if ($extension === 'svg') {
            // SVGs are vector; no WebP/AVIF raster conversion needed
            return [];
        }

        $directory = $options['output_dir'] ?? pathinfo($imagePath, PATHINFO_DIRNAME);
        $filename  = pathinfo($imagePath, PATHINFO_FILENAME);
        $generated = [];

        $webpQuality = (int) ($options['webp_quality'] ?? $this->getConfig('media.conversions.default_quality', $this->getConfig('media.webp_quality', self::DEFAULT_WEBP_QUALITY)));
        $avifQuality = (int) ($options['avif_quality'] ?? $this->getConfig('media.avif_quality', self::DEFAULT_AVIF_QUALITY));

        // 1. Generate Next-Gen WebP
        $webpTarget = $directory . DIRECTORY_SEPARATOR . $filename . '.webp';
        $webpResult = $this->convertToWebp($imagePath, $webpTarget, $webpQuality);
        if ($webpResult !== null) {
            $generated['webp'] = $webpResult;
        }

        // 2. Generate Next-Gen AVIF (if supported by environment)
        $avifTarget = $directory . DIRECTORY_SEPARATOR . $filename . '.avif';
        if ($this->supportsAvif()) {
            try {
                $avifImage = Image::load($imagePath);
                $avifImage->format('avif');
                $avifImage->quality($avifQuality);
                $avifImage->save($avifTarget);

                if (file_exists($avifTarget)) {
                    $generated['avif'] = $avifTarget;
                }
            } catch (\Throwable $e) {
                Log::warning('ImageOptimizerService: AVIF generation failed', [
                    'source' => $imagePath,
                    'target' => $avifTarget,
                    'error'  => $e->getMessage(),
                ]);
            }
        }

        return $generated;
    }

    /**
     * Optimize image: strips sensitive EXIF metadata, applies compression,
     * and generates Next-Gen WebP/AVIF formats.
     * 
     * @param string $imagePath
     * @param array $options
     * @return bool
     */
    public function optimize(string $imagePath, array $options = []): bool
    {
        if (!file_exists($imagePath)) {
            Log::warning('ImageOptimizerService::optimize: File not found', ['path' => $imagePath]);
            return false;
        }

        // 1. Strip sensitive EXIF metadata
        $this->stripExif($imagePath);

        // 2. Generate Next-Gen formats (WebP and AVIF) unless explicitly disabled
        $generateNextGen = $options['next_gen'] ?? true;
        if ($generateNextGen) {
            $nextGenFormats = $this->generateNextGenFormats($imagePath, $options);
            Log::info('ImageOptimizerService: Next-gen formats generated', [
                'source'  => $imagePath,
                'formats' => array_keys($nextGenFormats),
            ]);
        }

        return true;
    }

    /**
     * Centralized WebP conversion: converts a raster image into an optimized WebP file.
     * High performance, low memory overhead, and robust error handling.
     * 
     * @param string $sourcePath Path to source raster image
     * @param string|null $targetPath Destination WebP path (defaults to same name with .webp)
     * @param int|null $quality WebP quality (1-100, defaults to config)
     * @param int|null $maxWidth Optional maximum width (downscales if larger, keeping aspect ratio)
     * @return string|null Path to created WebP file, or null on failure
     */
    public function convertToWebp(string $sourcePath, ?string $targetPath = null, ?int $quality = null, ?int $maxWidth = null): ?string
    {
        if (!file_exists($sourcePath) || !is_readable($sourcePath)) {
            Log::warning('ImageOptimizerService::convertToWebp: Source file missing or unreadable', ['path' => $sourcePath]);
            return null;
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        if ($extension === 'svg') {
            return null; // Vector SVGs do not convert to raster WebP
        }

        $targetPath = $targetPath ?? (pathinfo($sourcePath, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . pathinfo($sourcePath, PATHINFO_FILENAME) . '.webp');
        $quality = $quality ?? (int) $this->getConfig('media.conversions.default_quality', $this->getConfig('media.webp_quality', self::DEFAULT_WEBP_QUALITY));
        $maxWidth = $maxWidth ?? (int) $this->getConfig('media.conversions.variants.original_webp.max_width', 2560);

        try {
            $image = Image::load($sourcePath);

            if ($maxWidth > 0 && $image->getWidth() > $maxWidth) {
                $image->width($maxWidth);
            }

            $image->format('webp');
            $image->quality(max(1, min(100, $quality)));
            $image->save($targetPath);

            return file_exists($targetPath) ? $targetPath : null;
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizerService: Spatie WebP conversion failed, attempting GD fallback', [
                'source' => $sourcePath,
                'target' => $targetPath,
                'error'  => $e->getMessage(),
            ]);

            return $this->fallbackGdWebp($sourcePath, $targetPath, $quality);
        }
    }

    /**
     * Fallback conversion via pure GD for environments where Spatie encounters driver issues.
     */
    private function fallbackGdWebp(string $sourcePath, string $targetPath, int $quality): ?string
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $data = file_get_contents($sourcePath);
            if ($data === false) {
                return null;
            }

            $im = @imagecreatefromstring($data);
            if ($im === false) {
                return null;
            }

            imagepalettetotruecolor($im);
            imagealphablending($im, true);
            imagesavealpha($im, true);

            $saved = imagewebp($im, $targetPath, max(1, min(100, $quality)));
            imagedestroy($im);

            return $saved && file_exists($targetPath) ? $targetPath : null;
        } catch (\Throwable $e) {
            Log::error('ImageOptimizerService: GD fallback WebP failed', [
                'source' => $sourcePath,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Generate standard WebP variants (thumb, list, preview, public) from a source image.
     * 
     * @param string $imagePath
     * @param string|null $outputDir
     * @return array<string, string> Map of variant_name => file_path
     */
    public function generateStandardWebpVariants(string $imagePath, ?string $outputDir = null): array
    {
        if (!file_exists($imagePath)) {
            return [];
        }

        $dir = $outputDir ?? pathinfo($imagePath, PATHINFO_DIRNAME);
        $name = pathinfo($imagePath, PATHINFO_FILENAME);
        $variants = (array) $this->getConfig('media.conversions.variants', []);
        $generated = [];

        foreach ($variants as $variantName => $spec) {
            if ($variantName === 'original_webp') {
                continue;
            }

            $width = (int) ($spec['width'] ?? 0);
            $height = (int) ($spec['height'] ?? 0);
            $quality = (int) ($spec['quality'] ?? 80);
            $sharpen = (int) ($spec['sharpen'] ?? 0);

            $targetPath = $dir . DIRECTORY_SEPARATOR . $name . '-' . $variantName . '.webp';

            try {
                $img = Image::load($imagePath);
                if ($width > 0 && $height > 0) {
                    $img->fit(\Spatie\Image\Enums\Fit::Crop, $width, $height);
                } elseif ($width > 0) {
                    $img->width($width);
                }
                if ($sharpen > 0) {
                    $img->sharpen($sharpen);
                }
                $img->format('webp');
                $img->quality($quality);
                $img->save($targetPath);

                if (file_exists($targetPath)) {
                    $generated[$variantName] = $targetPath;
                }
            } catch (\Throwable $e) {
                Log::warning("ImageOptimizerService: Failed generating WebP variant '{$variantName}'", [
                    'source' => $imagePath,
                    'target' => $targetPath,
                    'error'  => $e->getMessage(),
                ]);
            }
        }

        return $generated;
    }

    /**
     * Generate optimized thumbnail (and its WebP counterpart)
     */
    public function generateThumbnail(string $imagePath, int $width = 150, int $height = 150): ?string
    {
        if (!file_exists($imagePath)) {
            return null;
        }

        $dir = pathinfo($imagePath, PATHINFO_DIRNAME);
        $name = pathinfo($imagePath, PATHINFO_FILENAME);
        $ext = pathinfo($imagePath, PATHINFO_EXTENSION);
        $thumbPath = $dir . DIRECTORY_SEPARATOR . $name . "-thumb-{$width}x{$height}." . $ext;

        try {
            $img = Image::load($imagePath);
            $img->fit(\Spatie\Image\Enums\Fit::Crop, $width, $height);
            $img->optimize();
            $img->save($thumbPath);

            // Also produce WebP thumbnail
            $webpThumb = $dir . DIRECTORY_SEPARATOR . $name . "-thumb-{$width}x{$height}.webp";
            $webpImg = Image::load($imagePath);
            $webpImg->fit(\Spatie\Image\Enums\Fit::Crop, $width, $height);
            $webpImg->format('webp');
            $webpImg->save($webpThumb);

            return $thumbPath;
        } catch (\Throwable $e) {
            Log::error('ImageOptimizerService: Failed to generate thumbnail', [
                'path' => $imagePath,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Generate optimized preview image (and its WebP counterpart)
     */
    public function generatePreview(string $imagePath, int $width = 600, int $height = 600): ?string
    {
        if (!file_exists($imagePath)) {
            return null;
        }

        $dir = pathinfo($imagePath, PATHINFO_DIRNAME);
        $name = pathinfo($imagePath, PATHINFO_FILENAME);
        $ext = pathinfo($imagePath, PATHINFO_EXTENSION);
        $previewPath = $dir . DIRECTORY_SEPARATOR . $name . "-preview-{$width}x{$height}." . $ext;

        try {
            $img = Image::load($imagePath);
            $img->fit(\Spatie\Image\Enums\Fit::Contain, $width, $height);
            $img->optimize();
            $img->save($previewPath);

            // Also produce WebP preview
            $webpPreview = $dir . DIRECTORY_SEPARATOR . $name . "-preview-{$width}x{$height}.webp";
            $webpImg = Image::load($imagePath);
            $webpImg->fit(\Spatie\Image\Enums\Fit::Contain, $width, $height);
            $webpImg->format('webp');
            $webpImg->save($webpPreview);

            return $previewPath;
        } catch (\Throwable $e) {
            Log::error('ImageOptimizerService: Failed to generate preview', [
                'path' => $imagePath,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Check if AVIF encoding is supported in current PHP runtime.
     */
    public function supportsAvif(): bool
    {
        if (function_exists('imageavif')) {
            return true;
        }

        if (extension_loaded('imagick')) {
            $formats = \Imagick::queryFormats('AVIF');
            return !empty($formats);
        }

        return false;
    }

    /**
     * Pure GD raster rewrite fallback for stripping EXIF.
     */
    private function fallbackGdStrip(string $path, string $extension): bool
    {
        try {
            $content = file_get_contents($path);
            if ($content === false) {
                return false;
            }

            $gdImage = @imagecreatefromstring($content);
            if ($gdImage === false) {
                return false;
            }

            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    imagejpeg($gdImage, $path, self::DEFAULT_JPEG_QUALITY);
                    break;
                case 'png':
                    imagepng($gdImage, $path, 8);
                    break;
                case 'webp':
                    imagewebp($gdImage, $path, self::DEFAULT_WEBP_QUALITY);
                    break;
            }

            imagedestroy($gdImage);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Safely resolve config value when running inside or outside Laravel container.
     */
    private function getConfig(string $key, mixed $default = null): mixed
    {
        try {
            if (function_exists('config') && function_exists('app') && app()->bound('config')) {
                return config($key, $default);
            }
        } catch (\Throwable) {
            // Container/config not available (e.g. isolated PHPUnit test)
        }

        return $default;
    }
}
