<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\DTOs;

use Illuminate\Http\UploadedFile;

/**
 * Upload Media DTO
 * 
 * Data Transfer Object for media upload operations with native support
 * for multilingual SEO metadata (alt_text, title, caption).
 */
class UploadMediaDTO
{
    public function __construct(
        public readonly UploadedFile $file,
        public readonly string $collection = 'default',
        public readonly ?string $name = null,
        public readonly string|array|null $altText = null,
        public readonly string|array|null $title = null,
        public readonly string|array|null $caption = null,
        public readonly array $customProperties = [],
        public readonly ?string $modelType = null,
        public readonly ?string $modelId = null,
    ) {}

    /**
     * Create from array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            file: $data['file'],
            collection: $data['collection'] ?? 'default',
            name: $data['name'] ?? null,
            altText: $data['alt_text'] ?? $data['altText'] ?? $data['alt'] ?? null,
            title: $data['title'] ?? null,
            caption: $data['caption'] ?? $data['description'] ?? null,
            customProperties: $data['custom_properties'] ?? $data['customProperties'] ?? [],
            modelType: $data['model_type'] ?? $data['modelType'] ?? null,
            modelId: isset($data['model_id']) ? (string) $data['model_id'] : ($data['modelId'] ?? null),
        );
    }

    /**
     * Create from HTTP request
     */
    public static function fromRequest(array $requestData, UploadedFile $file): self
    {
        return new self(
            file: $file,
            collection: $requestData['collection'] ?? 'default',
            name: $requestData['name'] ?? $file->getClientOriginalName(),
            altText: $requestData['alt_text'] ?? $requestData['alt'] ?? null,
            title: $requestData['title'] ?? null,
            caption: $requestData['caption'] ?? $requestData['description'] ?? null,
            customProperties: $requestData['custom_properties'] ?? [],
            modelType: $requestData['model_type'] ?? null,
            modelId: isset($requestData['model_id']) ? (string) $requestData['model_id'] : null,
        );
    }

    /**
     * Build SEO metadata array formatted for custom_properties.
     */
    public function getSeoMetadata(): array
    {
        return [
            'alt_text' => $this->altText,
            'title'    => $this->title ?? $this->name,
            'caption'  => $this->caption,
        ];
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'collection'        => $this->collection,
            'name'              => $this->name,
            'alt_text'          => $this->altText,
            'title'             => $this->title,
            'caption'           => $this->caption,
            'seo'               => $this->getSeoMetadata(),
            'custom_properties' => $this->customProperties,
            'model_type'        => $this->modelType,
            'model_id'          => $this->modelId,
        ];
    }
}
