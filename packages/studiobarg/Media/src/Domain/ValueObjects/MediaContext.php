<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\ValueObjects;

/**
 * Immutable value object passed by every module that wants to attach media.
 *
 * ALL other modules (Article, Service, Property, User, …) must build a
 * MediaContext and call MediaStorageInterface.
 * Direct Spatie calls from outside this module are forbidden.
 */
final class MediaContext
{
    public function __construct(
        /** Fully-qualified model class, e.g. 'Studiobarg\Article\Infrastructure\Models\ArticleModel' */
        public readonly string $modelType,

        /** The owning model's primary key */
        public readonly string $modelId,

        /** Collection name: 'thumbnail', 'gallery', 'avatar', 'document', … */
        public readonly string $collection,

        /** Auth user ID (int or UUID string) who triggered the upload */
        public readonly int|string $uploadedBy,

        /** Arbitrary extra data (multilingual SEO metadata: alt_text, title, caption, etc.) */
        public readonly array $meta = [],
    ) {}

    /**
     * Create from a plain-array representation (useful in tests and request factories).
     */
    public static function fromArray(array $data): self
    {
        $uploadedBy = $data['uploaded_by'] ?? 0;
        if (! is_int($uploadedBy) && ! is_string($uploadedBy)) {
            $uploadedBy = 0;
        }

        return new self(
            modelType: $data['model_type'],
            modelId: (string) $data['model_id'],
            collection: $data['collection'] ?? 'default',
            uploadedBy: $uploadedBy,
            meta: $data['meta'] ?? [],
        );
    }

    /**
     * Return a new MediaContext enriched with multilingual SEO metadata.
     */
    public function withSeo(
        string|array|null $alt = null,
        string|array|null $title = null,
        string|array|null $caption = null
    ): self {
        $seo = array_filter([
            'alt_text' => $alt,
            'title'    => $title,
            'caption'  => $caption,
        ], fn ($val) => $val !== null);

        $mergedMeta = array_merge($this->meta, [
            'seo'      => $seo,
            'alt_text' => $alt,
            'alt'      => $alt,
            'title'    => $title,
            'caption'  => $caption,
        ]);

        return new self(
            modelType: $this->modelType,
            modelId: $this->modelId,
            collection: $this->collection,
            uploadedBy: $this->uploadedBy,
            meta: $mergedMeta,
        );
    }

    /**
     * Extract SEO metadata from meta array.
     */
    public function getSeoMetadata(): array
    {
        return [
            'alt_text' => $this->meta['seo']['alt_text'] ?? $this->meta['alt_text'] ?? $this->meta['alt'] ?? null,
            'title'    => $this->meta['seo']['title'] ?? $this->meta['title'] ?? null,
            'caption'  => $this->meta['seo']['caption'] ?? $this->meta['caption'] ?? null,
        ];
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        return $this->meta[$key] ?? $default;
    }

    public function toArray(): array
    {
        return [
            'model_type'  => $this->modelType,
            'model_id'    => $this->modelId,
            'collection'  => $this->collection,
            'uploaded_by' => $this->uploadedBy,
            'meta'        => $this->meta,
        ];
    }
}
