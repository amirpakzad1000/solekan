<?php

namespace Studiobarg\Article\Presentation\Http\Resources;

use Studiobarg\Article\Application\DTO\ArticleDTO;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        /** @var ArticleDTO $article */
        $article = $this->resource;

        return [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'thumbnail' => $article->thumbnail,
            'short_description' => $article->shortDescription,
            'reading_time' => $article->readingTime,
            'published_at' => $article->publishedAt,
            'category_id' => $article->categoryId,
        ];
    }
}

