<?php

namespace Studiobarg\Article\Presentation\Http\Resources;

use Studiobarg\Article\Application\DTO\ArticleDetailDTO;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        /** @var ArticleDetailDTO $detail */
        $detail = $this->resource;

        return [
            'article' => [
                'id' => $detail->article->id,
                'title' => $detail->article->title,
                'slug' => $detail->article->slug,
                // SEO fields removed - handled by global SEO module
                'thumbnail' => $detail->article->thumbnail,
                'banner' => $detail->article->banner,
                'category_id' => $detail->article->categoryId,
                'short_description' => $detail->article->shortDescription,
                'body' => $detail->article->body,
                'reading_time' => $detail->article->readingTime,
                'status' => $detail->article->status,
                'published_at' => $detail->article->publishedAt,
                'created_at' => $detail->article->createdAt,
                'updated_at' => $detail->article->updatedAt,
            ],
            'related_products' => [],
            'faqs' => $detail->faqs,
            'poll' => null,
            'special_offers' => $detail->specialOffers,
            'portfolios' => $detail->portfolios,
        ];
    }
}

