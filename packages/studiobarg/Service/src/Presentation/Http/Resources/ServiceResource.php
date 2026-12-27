<?php
namespace Studiobarg\Service\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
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
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'icon' => $this->icon ? url($this->icon) : null,
            'thumbnail' => $this->thumbnail ? url($this->thumbnail) : null,
            'banner' => $this->banner ? url($this->banner) : null,
            'published_at' => $this->published_at,

            // فیلدهای ترجمه‌شده
            'title' => $this->title, // astrotomic این را به زبان فعلی ترجمه می‌کند
            'slug' => $this->slug,
            'summary' => $this->summary,
            'content' => $this->content,

            // روابط (Relations)
            // از whenLoaded برای جلوگیری از لود شدن ناخواسته روابط استفاده می‌کنیم
            'category' => new CategoryResource($this->whenLoaded('category')),
            'sections' => ServiceSectionResource::collection($this->whenLoaded('sections')),
            'plans' => ServicePlanResource::collection($this->whenLoaded('plans')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),

            // فیلدهای متا برای سئو
            'meta' => [
                'title' => $this->meta_title,
                'description' => $this->meta_description,
                'keywords' => $this->keywords,
            ],

            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
