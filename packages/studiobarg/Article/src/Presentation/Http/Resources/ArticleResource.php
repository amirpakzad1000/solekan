<?php

namespace Studiobarg\Article\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;

class ArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->content,
            'short_description' => $this->short_description,
            'excerpt' => $this->excerpt,
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'published_at' => $this->published_at?->format('Y-m-d H:i:s'),
            'published_at_human' => $this->published_at?->diffForHumans(),
            'views' => $this->views,
            'reading_time' => $this->reading_time,
            'tags' => $this->tags,
            // SEO Data
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'meta_keywords' => $this->meta_keywords,
            'canonical_url' => $this->canonical_url,
            'og_title' => $this->og_title,
            'og_description' => $this->og_description,
            'og_image' => $this->og_image,
            'twitter_title' => $this->twitter_title,
            'twitter_description' => $this->twitter_description,
            'twitter_image' => $this->twitter_image,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            
            // Relationships
            'category' => [
                'id' => $this->category->id,
                'title' => $this->category->title,
                'slug' => $this->category->slug ?? null,
            ],
            'author' => [
                'id' => $this->author->id,
                'name' => $this->author->name,
                'email' => $this->author->email,
            ],
            
            // Media
            'featured_image' => $this->when($this->hasFeaturedImage(), [
                'url' => $this->featured_image_url,
                'thumb_url' => $this->featured_image_thumb_url,
            ]),
            'gallery' => $this->when($this->hasGallery(), $this->getGalleryImages()->map(function ($media) {
                return [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'thumb_url' => $media->getUrl('thumb'),
                    'preview_url' => $media->getUrl('preview'),
                    'large_url' => $media->getUrl('large'),
                    'name' => $media->name,
                    'size' => $media->size,
                    'mime_type' => $media->mime_type,
                ];
            })),
            'documents' => $this->when($this->hasDocuments(), $this->getDocuments()->map(function ($media) {
                return [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'name' => $media->name,
                    'size' => $media->size,
                    'mime_type' => $media->mime_type,
                ];
            })),
            
            // URLs
            'url' => $this->path(),
            'admin_url' => route('admin.articles.show', $this->id),
            'edit_url' => route('admin.articles.edit', $this->id),
        ];
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            ArticleStatus::DRAFT => 'پیش‌نویس',
            ArticleStatus::PUBLISHED => 'منتشر شده',
            default => 'نامشخص',
        };
    }
}
