<?php

declare(strict_types=1);

namespace Studiobarg\Page\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', \Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/i'],
            'content' => ['nullable', 'string'],
            'template' => ['nullable', 'string', 'in:default,about_us'],
            'translations' => ['sometimes', 'array'],
            'translations.*' => ['sometimes', 'array'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.body_html' => ['nullable', 'string'],
            'translations.*.seo_title' => ['nullable', 'string', 'max:60'],
            'translations.*.seo_description' => ['nullable', 'string', 'max:160'],
            'translations.*.slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/i'],
            'seo_data' => ['sometimes', 'array'],
            'seo_data.meta_title' => ['nullable', 'string', 'max:60'],
            'seo_data.meta_description' => ['nullable', 'string', 'max:160'],
            'seo_data.meta_keywords' => ['nullable', 'array'],
            'seo_data.canonical' => ['nullable', 'url'],
            'seo_data.robots' => ['nullable', 'string'],
            'hero' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'gallery' => ['nullable', 'array'],
            'gallery.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_hero' => ['nullable', 'boolean'],
            'remove_gallery_ids' => ['nullable', 'array'],
            'remove_gallery_ids.*' => ['string'], // media IDs are ULIDs
            'about_section_images' => ['nullable', 'array'],
            'about_section_images.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_about_section_images' => ['nullable', 'array'],
            'remove_about_section_images.*' => ['nullable', 'boolean'],
            'faqs' => ['nullable', 'array'],
            'faqs.*' => ['nullable', 'array'],
            'faqs.*.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.*.answer' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان صفحه الزامی است.',
            'title.max' => 'عنوان صفحه نمی‌تواند بیشتر از 255 کاراکتر باشد.',
            'slug.regex' => 'فرمت آدرس صفحه معتبر نیست.',
        ];
    }
}

