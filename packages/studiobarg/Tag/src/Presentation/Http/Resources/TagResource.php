<?php


declare(strict_types=1);

namespace Studiobarg\Tag\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TagResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // در معماری CQRS، این ریسورس معمولاً یک شیء خام دیتابیس (خروجی QueryService) را دریافت می‌کند
        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            // اگر در کوئری جوین زده باشید، اسلاگ هم اینجا مپ می‌شود
            'slug' => $this->slug ?? null,
            'created_at' => $this->created_at ?? null,
        ];
    }
}