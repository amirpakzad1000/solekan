<?php

namespace Studiobarg\Article\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Presentation\Http\Requests\Concerns\ArticleFaqFormFields;
use Studiobarg\Article\Presentation\Http\Requests\Concerns\ArticleContentLinkRules;
use Studiobarg\Seo\Presentation\Validation\SeoUiRules;

class UpdateArticleRequest extends FormRequest
{
    use ArticleFaqFormFields;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $article = $this->route('article');
        if ($article instanceof \Studiobarg\Article\Infrastructure\Models\ArticleModel) {
            return $user->can('editContent', $article) && in_array($article->status, ['draft', 'rejected', 'published'], true);
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $article = $this->route('article');
        $articleId = $article?->id ?? 'NULL';

        return array_merge([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'translations' => 'nullable|array',
            'translations.*.title' => 'nullable|string|max:255',
            'translations.*.slug' => 'nullable|string|max:255',
            'translations.*.excerpt' => 'nullable|string|max:1000',
            'translations.*.body_html' => 'nullable|string',
            'translations.*.body_delta' => 'nullable',
            'body' => 'required|string',
            'body_delta' => 'nullable',
            'excerpt' => 'nullable|string|max:1000',
            'short_description' => 'nullable|string|max:500',
            'status' => ['sometimes', 'required', \Illuminate\Validation\Rule::in([$article?->status])],
            'author_id' => 'prohibited',
            'category_id' => 'nullable|string|exists:categories,id',
            'published_at' => 'prohibited',
            'scheduled_at' => 'prohibited',
            'is_featured' => 'nullable|boolean',
            'priority' => 'nullable|integer|min:0|max:255',
            'internal_note' => 'nullable|string|max:2000',
            'updated_by' => 'prohibited',
            'approved_by' => 'prohibited',
            'approved_at' => 'prohibited',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
            'tags_en' => 'nullable|array',
            'tags_en.*' => 'string|max:100',
            'gallery' => 'nullable|array',
            'video_url' => 'nullable|url',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'featured_image_id' => 'nullable|string',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'title_en' => 'nullable|string|max:255',
            'slug_en' => 'nullable|string|max:255',
            'excerpt_en' => 'nullable|string|max:1000',
            'body_html_en' => 'nullable|string',
            'body_delta_en' => 'nullable',
            'seo_title_en' => 'nullable|string|max:60',
            'seo_description_en' => 'nullable|string|max:160',
            'seo_canonical_url_en' => 'nullable|url:http,https|max:255',
            'seo_robots_en' => ['nullable', \Illuminate\Validation\Rule::in(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'])],
        ], ArticleFaqs::localizedRules(), SeoUiRules::rules(), ArticleContentLinkRules::rules(
            $this->route('article') instanceof \Studiobarg\Article\Infrastructure\Models\ArticleModel
                ? (string) $this->route('article')->id : null
        ));
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان مقاله الزامی است.',
            'body.required' => 'محتوای مقاله الزامی است.',
            'status.required' => 'وضعیت مقاله الزامی است.',
            'status.in' => 'تغییر وضعیت از صفحه گردش کار انجام می‌شود.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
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

        // Map description to body for backward compatibility
        if ($this->has('description') && !$this->has('body')) {
            $this->merge([
                'body' => $this->description
            ]);
        }

        // bootstrap-tagsinput submits tags as comma-separated string; normalize to array
        if ($this->has('tags') && is_string($this->tags)) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $this->tags))));
            $this->merge(['tags' => $tags]);
        }

        // Normalize is_featured: checkbox sends "1" when checked, nothing when unchecked.
        // Always ensure a boolean value is present so the handler can explicitly set false.
        $this->merge([
            'is_featured' => (bool) $this->input('is_featured', false),
        ]);
    }
}
