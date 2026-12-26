<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\ValueObjects;

/**
 * Immutable data-transfer object representing a persisted media record.
 *
 * Provides native support for multilingual SEO metadata (alt_text, title, caption)
 * and next-gen conversion inspection.
 *
 * Application and presentation layers work with MediaDTO, never with
 * Eloquent models or Spatie objects directly.
 */
final class MediaDTO
{
    public function __construct(
        public readonly string  $id,
        public readonly string  $name,
        public readonly string  $fileName,
        public readonly string  $mimeType,
        public readonly string  $disk = 'public',
        public readonly string  $collection = 'default',
        public readonly int     $size = 0,
        public readonly ?string $modelType = null,
        public readonly ?string $modelId = null,
        public readonly string  $status = 'ready',            // pending | processing | ready | failed
        public readonly ?string $contentHash = null,
        public readonly ?string $cdnUrl = null,
        public readonly array   $customProperties = [],
        public readonly array   $generatedConversions = [],
        public readonly int     $orderColumn = 0,
        public readonly ?\DateTimeImmutable $createdAt = null,
        public readonly ?\DateTimeImmutable $updatedAt = null,
        public readonly bool $duplicateReused = false,
    ) {}

    public function withDuplicateReused(bool $duplicateReused = true): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            fileName: $this->fileName,
            mimeType: $this->mimeType,
            disk: $this->disk,
            collection: $this->collection,
            size: $this->size,
            modelType: $this->modelType,
            modelId: $this->modelId,
            status: $this->status,
            contentHash: $this->contentHash,
            cdnUrl: $this->cdnUrl,
            customProperties: $this->customProperties,
            generatedConversions: $this->generatedConversions,
            orderColumn: $this->orderColumn,
            createdAt: $this->createdAt,
            updatedAt: $this->updatedAt,
            duplicateReused: $duplicateReused,
        );
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function hasConversion(string $name): bool
    {
        return isset($this->generatedConversions[$name])
            && $this->generatedConversions[$name] === true;
    }

    public function hasWebp(): bool
    {
        return $this->hasConversion('webp') || isset($this->customProperties['next_gen']['webp']);
    }

    public function hasAvif(): bool
    {
        return $this->hasConversion('avif') || isset($this->customProperties['next_gen']['avif']);
    }

    public function getCustomProperty(string $key, mixed $default = null): mixed
    {
        return $this->customProperties[$key] ?? $default;
    }

    /**
     * Resolve localized SEO Alt Text with fallback.
     */
    public function getAlt(?string $locale = null): ?string
    {
        $raw = $this->customProperties['seo']['alt_text']
            ?? $this->customProperties['alt_text']
            ?? $this->customProperties['alt']
            ?? null;

        return $this->resolveLocalizedValue($raw, $locale);
    }

    /**
     * Resolve localized SEO Title with fallback.
     */
    public function getTitle(?string $locale = null): ?string
    {
        $raw = $this->customProperties['seo']['title']
            ?? $this->customProperties['title']
            ?? $this->name;

        return $this->resolveLocalizedValue($raw, $locale);
    }

    /**
     * Resolve localized SEO Caption/Description with fallback.
     */
    public function getCaption(?string $locale = null): ?string
    {
        $raw = $this->customProperties['seo']['caption']
            ?? $this->customProperties['caption']
            ?? $this->customProperties['description']
            ?? null;

        return $this->resolveLocalizedValue($raw, $locale);
    }

    /**
     * Retrieve full structured multilingual SEO metadata array.
     */
    public function getSeoMetadata(): array
    {
        return [
            'alt_text' => $this->customProperties['seo']['alt_text'] ?? $this->customProperties['alt_text'] ?? null,
            'title'    => $this->customProperties['seo']['title'] ?? $this->customProperties['title'] ?? null,
            'caption'  => $this->customProperties['seo']['caption'] ?? $this->customProperties['caption'] ?? null,
        ];
    }

    /**
     * Helper to resolve localized string from string or associative multilingual array.
     */
    private function resolveLocalizedValue(mixed $value, ?string $locale = null): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        if (is_array($value)) {
            if ($locale !== null && isset($value[$locale])) {
                return (string) $value[$locale];
            }

            $currentLocale = function_exists('app') ? app()->getLocale() : 'en';
            if (isset($value[$currentLocale])) {
                return (string) $value[$currentLocale];
            }

            $fallbackLocale = function_exists('config') ? config('app.fallback_locale', 'en') : 'en';
            if (isset($value[$fallbackLocale])) {
                return (string) $value[$fallbackLocale];
            }

            $first = reset($value);
            return is_string($first) ? $first : null;
        }

        return (string) $value;
    }

    public function toArray(): array
    {
        return [
            'id'                    => $this->id,
            'name'                  => $this->name,
            'file_name'             => $this->fileName,
            'mime_type'             => $this->mimeType,
            'disk'                  => $this->disk,
            'collection'            => $this->collection,
            'size'                  => $this->size,
            'model_type'            => $this->modelType,
            'model_id'              => $this->modelId,
            'status'                => $this->status,
            'content_hash'          => $this->contentHash,
            'cdn_url'               => $this->cdnUrl,
            'seo'                   => $this->getSeoMetadata(),
            'alt'                   => $this->getAlt(),
            'title'                 => $this->getTitle(),
            'caption'               => $this->getCaption(),
            'has_webp'              => $this->hasWebp(),
            'has_avif'              => $this->hasAvif(),
            'custom_properties'     => $this->customProperties,
            'generated_conversions' => $this->generatedConversions,
            'order_column'          => $this->orderColumn,
            'created_at'            => $this->createdAt?->format(\DateTimeInterface::ATOM),
            'updated_at'            => $this->updatedAt?->format(\DateTimeInterface::ATOM),
        ];
    }
}
