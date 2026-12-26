<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Entities;

use Studiobarg\Media\Domain\ValueObjects\MediaSize;
use Studiobarg\Media\Domain\ValueObjects\MediaType;

/**
 * Media Domain Entity
 * 
 * Pure domain entity without Eloquent dependencies.
 * Contains business logic, validation, and multilingual SEO metadata management.
 */
class Media
{
    private string $id;
    private string $name;
    private string $fileName;
    private string $mimeType;
    private MediaType $type;
    private MediaSize $size;
    private string $disk;
    private string $collectionName;
    private ?string $modelType = null;
    private ?string $modelId = null;
    private array $customProperties = [];
    private array $generatedConversions = [];
    private int $orderColumn = 0;
    private ?\DateTimeInterface $createdAt = null;
    private ?\DateTimeInterface $updatedAt = null;
    private bool $duplicateReused = false;

    public function __construct(
        string $id,
        string $name,
        string $fileName,
        string $mimeType,
        MediaSize $size,
        string $disk = 'public',
        string $collectionName = 'default'
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->fileName = $fileName;
        $this->mimeType = $mimeType;
        $this->type = MediaType::fromMimeType($mimeType);
        $this->size = $size;
        $this->disk = $disk;
        $this->collectionName = $collectionName;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getType(): MediaType
    {
        return $this->type;
    }

    public function getSize(): MediaSize
    {
        return $this->size;
    }

    public function getDisk(): string
    {
        return $this->disk;
    }

    public function getCollectionName(): string
    {
        return $this->collectionName;
    }

    public function setCollectionName(string $collectionName): void
    {
        $this->collectionName = $collectionName;
    }

    public function getModelType(): ?string
    {
        return $this->modelType;
    }

    public function setModelType(?string $modelType): void
    {
        $this->modelType = $modelType;
    }

    public function getModelId(): ?string
    {
        return $this->modelId;
    }

    public function setModelId(?string $modelId): void
    {
        $this->modelId = $modelId;
    }

    public function getCustomProperties(): array
    {
        return $this->customProperties;
    }

    public function setCustomProperties(array $customProperties): void
    {
        $this->customProperties = $customProperties;
    }

    public function addCustomProperty(string $key, mixed $value): void
    {
        $this->customProperties[$key] = $value;
    }

    public function getCustomProperty(string $key, mixed $default = null): mixed
    {
        return $this->customProperties[$key] ?? $default;
    }

    // -------------------------------------------------------------------------
    // Multilingual SEO Metadata Infrastructure
    // -------------------------------------------------------------------------

    /**
     * Get multilingual SEO metadata array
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
     * Set structured multilingual SEO metadata
     */
    public function setSeoMetadata(array $seo): void
    {
        $this->customProperties['seo'] = [
            'alt_text' => $seo['alt_text'] ?? $seo['alt'] ?? null,
            'title'    => $seo['title'] ?? null,
            'caption'  => $seo['caption'] ?? $seo['description'] ?? null,
        ];

        // Also sync top-level keys for backwards compatibility
        if (isset($seo['alt_text'])) {
            $this->customProperties['alt_text'] = $seo['alt_text'];
        }
        if (isset($seo['title'])) {
            $this->customProperties['title'] = $seo['title'];
        }
        if (isset($seo['caption'])) {
            $this->customProperties['caption'] = $seo['caption'];
        }
    }

    public function getAltText(?string $locale = null): ?string
    {
        $raw = $this->customProperties['seo']['alt_text']
            ?? $this->customProperties['alt_text']
            ?? $this->customProperties['alt']
            ?? null;

        return $this->resolveLocale($raw, $locale);
    }

    public function setAltText(string|array|null $altText): void
    {
        $this->customProperties['seo']['alt_text'] = $altText;
        $this->customProperties['alt_text'] = $altText;
    }

    public function getTitle(?string $locale = null): ?string
    {
        $raw = $this->customProperties['seo']['title']
            ?? $this->customProperties['title']
            ?? $this->name;

        return $this->resolveLocale($raw, $locale);
    }

    public function setTitle(string|array|null $title): void
    {
        $this->customProperties['seo']['title'] = $title;
        $this->customProperties['title'] = $title;
    }

    public function getCaption(?string $locale = null): ?string
    {
        $raw = $this->customProperties['seo']['caption']
            ?? $this->customProperties['caption']
            ?? $this->customProperties['description']
            ?? null;

        return $this->resolveLocale($raw, $locale);
    }

    public function setCaption(string|array|null $caption): void
    {
        $this->customProperties['seo']['caption'] = $caption;
        $this->customProperties['caption'] = $caption;
    }

    private function resolveLocale(mixed $value, ?string $locale = null): ?string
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

            $current = function_exists('app') ? app()->getLocale() : 'en';
            if (isset($value[$current])) {
                return (string) $value[$current];
            }

            $first = reset($value);
            return is_string($first) ? $first : null;
        }

        return (string) $value;
    }

    // -------------------------------------------------------------------------
    // Conversions & Status
    // -------------------------------------------------------------------------

    public function getGeneratedConversions(): array
    {
        return $this->generatedConversions;
    }

    public function setGeneratedConversions(array $conversions): void
    {
        $this->generatedConversions = $conversions;
    }

    public function hasConversion(string $conversionName): bool
    {
        return isset($this->generatedConversions[$conversionName]) 
            && $this->generatedConversions[$conversionName] === true;
    }

    public function getOrderColumn(): int
    {
        return $this->orderColumn;
    }

    public function setOrderColumn(int $orderColumn): void
    {
        $this->orderColumn = $orderColumn;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public function isAttached(): bool
    {
        return $this->modelType !== null && $this->modelId !== null;
    }

    public function isStandalone(): bool
    {
        return !$this->isAttached();
    }

    public function isDuplicateReused(): bool
    {
        return $this->duplicateReused;
    }

    public function markDuplicateReused(bool $duplicateReused = true): void
    {
        $this->duplicateReused = $duplicateReused;
    }
}
