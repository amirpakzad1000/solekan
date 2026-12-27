<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\DTO;

use Studiobarg\Service\Domain\Entities\Service;
use Carbon\Carbon;

class ServiceDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $description,
        public readonly string $shortDescription,
        public readonly ?string $authorId,
        public readonly string $status,
        public readonly ?string $publishedAt,
        public readonly array $categories,
        public readonly array $tags,
        public readonly string $metaTitle,
        public readonly string $metaDescription,
        public readonly ?string $categoryId,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly mixed $category = null,
        public readonly mixed $author = null
    ) {
    }

    public static function fromEntity(Service $service, mixed $category = null, mixed $author = null): self
    {
        return new self(
            id: (string) $service->getId(),
            title: $service->getTitle(),
            description: $service->getDescription(),
            shortDescription: $service->getShortDescription(),
            authorId: $service->getAuthorId(),
            status: $service->getStatus()->value,
            publishedAt: $service->getPublishedAt()?->format('Y-m-d H:i:s'),
            categories: (array)$service->getCategoryId(),
            tags: $service->getTags(),
            metaTitle: $service->getMetaTitle(),
            metaDescription: $service->getMetaDescription(),
            categoryId: $service->getCategoryId(),
            createdAt: $service->getCreatedAt()->format('Y-m-d H:i:s'),
            updatedAt: $service->getUpdatedAt()->format('Y-m-d H:i:s'),
            category: $category,
            author: $author
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'shortDescription' => $this->shortDescription,
            'description' => $this->description,
            'author_id' => $this->authorId,
            'status' => $this->status,
            'published_at' => $this->publishedAt,
            'categories' => $this->categories,
            'tags' => $this->tags,
            'category_id' => $this->categoryId,
            'short_description' => $this->shortDescription,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    /**
     * Get published_at as Carbon instance
     */
    public function getPublishedAt(): ?Carbon
    {
        return $this->publishedAt ? Carbon::parse($this->publishedAt) : null;
    }

    public function getCreatedAt(): Carbon
    {
        return Carbon::parse($this->createdAt);
    }

    public function getUpdatedAt(): Carbon
    {
        return Carbon::parse($this->updatedAt);
    }

    /**
     * Magic getter for view compatibility (published_at, featured_image_url, etc.)
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'published_at' => $this->getPublishedAt(),
            'created_at' => $this->getCreatedAt(),
            'updated_at' => $this->getUpdatedAt(),
            'reading_time' => $this->readingTime,
            'short_description' => $this->shortDescription,
            default => null,
        };
    }

    /**
     * Magic method for method calls (hasFeaturedImage, etc.)
     */
    public function __call(string $name, array $arguments): mixed
    {
        return match ($name) {
            'hasFeaturedImage' => $this->hasFeaturedImage(),
            default => null,
        };
    }
}
