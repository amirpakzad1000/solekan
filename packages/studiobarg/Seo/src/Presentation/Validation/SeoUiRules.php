<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Validation;

use Illuminate\Validation\Rule;

final class SeoUiRules
{
    /**
     * Property-admin SEO UI field rules (shared).
     *
     * Field names MUST match the Property admin UX.
     */
    public static function rules(): array
    {
        return [
            'seo_meta_title' => 'nullable|string|max:60',
            'seo_meta_description' => 'nullable|string|max:160',
            'seo_slug' => 'nullable|string|max:255',
            'seo_robots' => ['nullable', Rule::in(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'])],
            'seo_canonical_url' => 'nullable|url|max:255',
        ];
    }
}

