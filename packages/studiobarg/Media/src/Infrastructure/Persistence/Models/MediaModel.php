<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;

/**
 * Infrastructure persistence model.
 *
 * Rules:
 *  - No business logic. No URL rewriting. No conditional checks.
 *  - Accessors/mutators allowed ONLY for attribute casting convenience.
 *  - The only Spatie override allowed: getPath() for legacy path migration.
 */
class MediaModel extends SpatieMedia
{
    use HasUlids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'file_name',
        'mime_type',
        'disk',
        'conversions_disk',
        'size',
        'manipulations',
        'custom_properties',
        'generated_conversions',
        'responsive_images',
        'order_column',
        'collection_name',
        'model_type',
        'model_id',
        'uuid',
        'status',
        'content_hash',
        'cdn_url',
    ];

    protected $attributes = [
        'manipulations'         => '[]',
        'custom_properties'     => '[]',
        'generated_conversions' => '[]',
        'responsive_images'     => '[]',
        'order_column'          => 0,
    ];

    protected $casts = [
        'manipulations'          => 'array',
        'custom_properties'      => 'array',
        'generated_conversions'  => 'array',
        'responsive_images'      => 'array',
        'size'                   => 'integer',
        'order_column'           => 'integer',
    ];

    protected $appends = [
        'original_url',
        'preview_url',
        'url',
        'webp_url',
    ];

    public function getUrl(string $conversionName = ''): string
    {
        $manualPath = $this->manualConversionPath($conversionName);
        if ($manualPath !== null) {
            return Storage::disk($this->conversions_disk ?: $this->disk)->url($manualPath);
        }

        return parent::getUrl($conversionName);
    }

    public function getPathRelativeToRoot(string $conversionName = ''): string
    {
        return $this->manualConversionPath($conversionName) ?? parent::getPathRelativeToRoot($conversionName);
    }

    private function manualConversionPath(string $conversionName): ?string
    {
        // Only our own pipeline sets next_gen. Native Spatie conversions retain their URL behavior.
        if (!array_key_exists('next_gen', $this->custom_properties ?? [])
            || !in_array($conversionName, ['webp', 'avif', 'thumb', 'list', 'preview', 'public'], true)
            || !$this->hasGeneratedConversion($conversionName)) {
            return null;
        }

        $extension = $conversionName === 'avif' ? 'avif' : 'webp';
        $base = pathinfo($this->file_name, PATHINFO_FILENAME);

        return (new ModulesPathGenerator())->getPathForConversions($this) . $base . '-' . $conversionName . '.' . $extension;
    }

    public function getMediaConversionNames(): array
    {
        $class = Relation::getMorphedModel((string) $this->model_type) ?? $this->model_type;
        $registered = is_string($class) && is_a($class, HasMedia::class, true)
            ? parent::getMediaConversionNames()
            : [];
        $manual = array_filter(
            array_keys($this->generated_conversions ?? []),
            fn (string $name): bool => $this->manualConversionPath($name) !== null,
        );

        return array_values(array_unique(array_merge($registered, $manual)));
    }

    public function getConversionsDiskAttribute(?string $value): string
    {
        // Older rows can have a null conversions_disk; Spatie's exact-file remover
        // still needs the actual disk when deleting their conversions.
        return $value ?: (string) ($this->attributes['disk'] ?? config('media.disk', 'public'));
    }

    public function getUrlAttribute(): string
    {
        return $this->getUrl();
    }

    protected function previewUrl(): Attribute
    {
        return Attribute::get(function (): string {
            try {
                $diskName = $this->disk ?: (string) config('media.disk', 'public');
                $disk = Storage::disk($diskName);
                $pathGenerator = new ModulesPathGenerator();
                $dir = $pathGenerator->getPath($this);
                $convDir = $pathGenerator->getPathForConversions($this);
                $baseName = pathinfo((string) $this->file_name, PATHINFO_FILENAME);

                foreach (['-preview.webp', '-thumb.webp', '-list.webp', '-webp.webp'] as $suffix) {
                    $candidate = $convDir . $baseName . $suffix;
                    if ($disk->exists($candidate)) {
                        return $disk->url($candidate);
                    }
                }

                if ($this->hasGeneratedConversion('preview')) {
                    $spatieConvPath = $convDir . $this->getConversionFileName('preview');
                    if ($disk->exists($spatieConvPath)) {
                        return $this->getUrl('preview');
                    }
                }

                $webpSibling = $dir . $baseName . '.webp';
                if ($disk->exists($webpSibling)) {
                    return $disk->url($webpSibling);
                }

                if ($disk->exists($dir . $this->file_name)) {
                    return $this->getUrl();
                }
            } catch (\Throwable) {
            }

            return $this->getUrl();
        });
    }

    public function getWebpUrlAttribute(): string
    {
        return $this->getWebpUrl();
    }

    /**
     * Resolve the optimal WebP URL for this media item.
     * Safely checks file presence on disk before delegating to Spatie getUrl() to prevent InvalidConversion exceptions.
     */
    public function getWebpUrl(string $conversion = ''): string
    {
        try {
            $disk = Storage::disk($this->disk ?? 'public');
            $pathGenerator = new \Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator();
            $baseName = pathinfo((string) $this->file_name, PATHINFO_FILENAME);
            $destinationDir = $pathGenerator->getPath($this);
            $conversionsDir = $pathGenerator->getPathForConversions($this);

            if ($conversion !== '' && $this->manualConversionPath($conversion) !== null) {
                return $this->getUrl($conversion);
            }

            // 1. Direct WebP sibling (e.g. image.webp)
            $webpSiblingPath = $destinationDir . $baseName . '.webp';
            if ($disk->exists($webpSiblingPath)) {
                return $disk->url($webpSiblingPath);
            }

            // 2. Conversion variant on disk (e.g. conversions/image-public.webp, conversions/image-webp.webp)
            $variant = $conversion !== '' ? $conversion : 'webp';
            $variantPath = $conversionsDir . $baseName . '-' . $variant . '.webp';
            if ($disk->exists($variantPath)) {
                return $disk->url($variantPath);
            }
        } catch (\Throwable) {}

        // 3. Fallback through Spatie conversion with try-catch guard
        if ($conversion !== '') {
            try {
                if ($this->hasGeneratedConversion($conversion)) {
                    return $this->getUrl($conversion);
                }
            } catch (\Throwable) {}
        }

        try {
            if ($this->hasGeneratedConversion('webp')) {
                return $this->getUrl('webp');
            }
        } catch (\Throwable) {}

        try {
            return $this->getUrl();
        } catch (\Throwable) {
            return '';
        }
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Optional config-driven legacy path fallback (via config('media.legacy_path_map')).
     */
    public function getPath(string $conversionName = ''): string
    {
        $path = parent::getPath($conversionName);
        $legacyMap = (array) config('media.legacy_path_map', []);

        if ($legacyMap === []) {
            return $path;
        }

        $disk = $this->disk ?? (string) config('media.disk', 'public');
        $fileName = $conversionName !== ''
            ? $this->getConversionFileName($conversionName)
            : $this->file_name;

        foreach ($legacyMap as $currentPrefix => $legacyPrefix) {
            if (is_string($currentPrefix) && is_string($legacyPrefix) && str_contains($path, $currentPrefix)) {
                if (!Storage::disk($disk)->exists($path . $fileName)) {
                    $legacyPath = str_replace($currentPrefix, $legacyPrefix, $path);
                    if (Storage::disk($disk)->exists($legacyPath . $fileName)) {
                        return $legacyPath;
                    }
                }
            }
        }

        return $path;
    }

    // -------------------------------------------------------------------------
    // Read-only accessors (pure attribute convenience)
    // -------------------------------------------------------------------------

    public function getAltAttribute(): ?string
    {
        $val = $this->custom_properties['alt'] ?? $this->custom_properties['alt_text'] ?? null;
        if (is_array($val)) {
            $locale = app()->getLocale();
            return $val[$locale] ?? $val[config('app.fallback_locale', 'en')] ?? reset($val) ?: null;
        }

        return is_string($val) ? $val : null;
    }

    public function getDescriptionAttribute(): ?string
    {
        $val = $this->custom_properties['description'] ?? $this->custom_properties['caption'] ?? null;
        if (is_array($val)) {
            $locale = app()->getLocale();
            return $val[$locale] ?? $val[config('app.fallback_locale', 'en')] ?? reset($val) ?: null;
        }

        return is_string($val) ? $val : null;
    }

    // -------------------------------------------------------------------------
    // Media type helpers
    // -------------------------------------------------------------------------

    public function isImage(): bool
    {
        if ($this->mime_type && str_starts_with($this->mime_type, 'image/')) {
            return true;
        }

        $extension = strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg', 'avif'], true);
    }

    public function isVideo(): bool
    {
        if ($this->mime_type && str_starts_with($this->mime_type, 'video/')) {
            return true;
        }

        $extension = strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv', 'flv', 'wmv'], true);
    }

    public function isAudio(): bool
    {
        if ($this->mime_type && str_starts_with($this->mime_type, 'audio/')) {
            return true;
        }

        $extension = strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));

        return in_array($extension, ['mp3', 'wav', 'ogg', 'aac', 'flac', 'm4a', 'wma'], true);
    }

    public function isDocument(): bool
    {
        if ($this->isImage() || $this->isVideo() || $this->isAudio()) {
            return false;
        }

        return true;
    }

    public function getType(): string
    {
        if ($this->isImage()) {
            return 'image';
        }
        if ($this->isVideo()) {
            return 'video';
        }
        if ($this->isAudio()) {
            return 'audio';
        }

        return 'document';
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function getConversionFileName(string $conversionName): string
    {
        $info = pathinfo($this->file_name);

        return ($info['filename'] ?? '') . '-' . $conversionName . '.' . ($info['extension'] ?? '');
    }
}
