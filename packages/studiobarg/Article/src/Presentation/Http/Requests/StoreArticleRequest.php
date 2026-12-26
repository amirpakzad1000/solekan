<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Presentation\Http\Requests\Concerns\ArticleFaqFormFields;
use Studiobarg\Article\Presentation\Http\Requests\Concerns\ArticleContentLinkRules;
use Studiobarg\Seo\Presentation\Validation\SeoUiRules;

class StoreArticleRequest extends FormRequest
{
    use ArticleFaqFormFields;

    public function authorize(): bool
    {
        return $this->user()?->can('create', \Studiobarg\Article\Infrastructure\Models\ArticleModel::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            // --- Persian Content ---
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255', // Optional user input, uniqueness checked in Slug Module
            'body' => 'required|string',
            'body_delta' => 'nullable', // Editor.js JSON payload (string or array)
            'excerpt' => 'nullable|string|max:1000',

            // --- Multi-locale Translations ---
            'translations' => 'nullable|array',
            'translations.*.title' => 'nullable|string|max:255',
            'translations.*.slug' => 'nullable|string|max:255',
            'translations.*.excerpt' => 'nullable|string|max:1000',
            'translations.*.body_html' => 'nullable|string',
            'translations.*.body_delta' => 'nullable',

            // --- English Content ---
            'title_en' => 'nullable|string|max:255',
            'slug_en' => 'nullable|string|max:255',
            'body_html_en' => 'nullable|string',
            'body_delta_en' => 'nullable', // Editor.js JSON payload (string or array)
            'excerpt_en' => 'nullable|string|max:1000',

            // --- SEO (English) ---
            'seo_title_en' => 'nullable|string|max:60',
            'seo_description_en' => 'nullable|string|max:160',
            'seo_canonical_url_en' => 'nullable|url:http,https|max:255',
            'seo_robots_en' => ['nullable', \Illuminate\Validation\Rule::in(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'])],

            // --- Status & Publishing ---
            'status' => 'required|in:draft,pending',
            'category_id' => 'nullable|uuid|exists:categories,id',
            'published_at' => 'prohibited',
            'scheduled_at' => 'prohibited',

            // --- Media (file upload, will be converted to media_id in controller) ---
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'featured_image_id' => 'nullable|string',

            // --- Featured Flag ---
            'is_featured' => 'nullable|boolean',
            'priority' => 'nullable|integer|min:0|max:255',

            // --- Tags (Bilingual fa and en) ---
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
            'tags_en' => 'nullable|array',
            'tags_en.*' => 'string|max:100',
        ], ArticleFaqs::localizedRules(), SeoUiRules::rules(), ArticleContentLinkRules::rules());
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان مقاله الزامی است.',
            'title.max' => 'عنوان نباید بیشتر از 255 کاراکتر باشد.',
            'body.required' => 'متن مقاله الزامی است.',
            'status.required' => 'وضعیت مقاله الزامی است.',
            'status.in' => 'ابتدا مقاله را به‌عنوان پیش‌نویس یا در انتظار بررسی ذخیره کنید.',
            'category_id.exists' => 'دسته‌بندی انتخاب شده معتبر نیست.',
            'featured_image.image' => 'فایل باید تصویر باشد.',
            'featured_image.mimes' => 'فرمت تصویر باید jpeg, png, jpg یا webp باشد.',
            'featured_image.max' => 'حجم تصویر نباید بیشتر از 2MB باشد.',
            'scheduled_at.after' => 'زمان زمان‌بندی باید در آینده باشد.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Normalize translations array and bidirectional compatibility with flat fields
        $translations = $this->input('translations', []);
        if (!is_array($translations)) {
            $translations = [];
        }

        // FA translation sync
        if (!isset($translations['fa']) || !is_array($translations['fa'])) {
            $translations['fa'] = [];
        }
        if (!isset($translations['fa']['title']) && $this->filled('title')) {
            $translations['fa']['title'] = $this->input('title');
        }
        if (!isset($translations['fa']['slug']) && $this->filled('slug')) {
            $translations['fa']['slug'] = $this->input('slug');
        }
        if (isset($translations['fa']['title']) && !$this->filled('title')) {
            $this->merge(['title' => $translations['fa']['title']]);
        }
        if (isset($translations['fa']['slug']) && !$this->filled('slug')) {
            $this->merge(['slug' => $translations['fa']['slug']]);
        }

        // EN translation sync
        if (!isset($translations['en']) || !is_array($translations['en'])) {
            $translations['en'] = [];
        }
        if (!isset($translations['en']['title']) && $this->filled('title_en')) {
            $translations['en']['title'] = $this->input('title_en');
        }
        if (!isset($translations['en']['slug']) && $this->filled('slug_en')) {
            $translations['en']['slug'] = $this->input('slug_en');
        }
        if (isset($translations['en']['title']) && !$this->filled('title_en')) {
            $this->merge(['title_en' => $translations['en']['title']]);
        }
        if (isset($translations['en']['slug']) && !$this->filled('slug_en')) {
            $this->merge(['slug_en' => $translations['en']['slug']]);
        }

        $this->merge(['translations' => $translations]);

        // Convert checkbox to boolean
        if ($this->has('is_featured')) {
            $this->merge([
                'is_featured' => filter_var($this->is_featured, FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        // Parse tags string to array if needed
        if ($this->has('tags') && is_string($this->tags)) {
            $this->merge([
                'tags' => array_filter(array_map('trim', explode(',', $this->tags))),
            ]);
        }

    }
}