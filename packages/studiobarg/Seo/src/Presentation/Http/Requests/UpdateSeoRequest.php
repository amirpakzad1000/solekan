<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class UpdateSeoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        return $user->can('update', EloquentSeoMeta::class);
    }

    public function rules(): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords' => ['nullable', 'array'],
            'canonical' => ['nullable', 'url:http,https'],
            'robots' => ['nullable', 'string', 'max:50'],
            'hreflang' => ['nullable', 'array'],
            'og' => ['nullable', 'array'],
            'twitter' => ['nullable', 'array'],
            'structured_data' => ['nullable', 'array'],
            'schema_type' => ['nullable', 'string', 'max:100'],
            'sitemap_priority' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'sitemap_changefreq' => ['nullable', 'string', 'in:always,hourly,daily,weekly,monthly,yearly,never'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
