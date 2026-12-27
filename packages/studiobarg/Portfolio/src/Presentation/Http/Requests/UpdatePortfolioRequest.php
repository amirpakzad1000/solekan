<?php

namespace Studiobarg\Portfolio\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $portfolio = $this->route('portfolio');

        return $this->user()?->can('update', $portfolio ?? \Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::class) ?? false;
    }

    public function rules(): array
    {
        $portfolioId = $this->route('portfolio');

        return [
            // فیلدهای اصلی
            'status'        => ['required', 'in:active,inactive'],
            'category_id'   => ['nullable', 'string', 'exists:categories,id'],
            'client_name'   => ['nullable', 'string', 'max:255'],
            'project_url'   => ['nullable', 'url', 'max:2048'],
            'start_date'    => ['nullable', 'date'],
            'end_date'      => ['nullable', 'date', 'after_or_equal:start_date'],
            'service_ids' => \Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled() ? ['nullable', 'array'] : ['prohibited'],
            'service_ids.*' => \Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled() ? ['uuid', 'exists:services,id'] : ['prohibited'],

            // ترجمه‌ها
            'translations'                     => ['required', 'array'],
            'translations.fa'                  => ['required', 'array'],
            'translations.fa.title'            => ['required', 'string', 'max:255'],
            'translations.fa.client_name'      => ['nullable', 'string', 'max:255'],
            'translations.fa.slug'             => ['nullable', 'string', 'max:255'],
            'translations.fa.description'      => ['nullable', 'string', 'max:10000'],
            'translations.fa.meta_title'       => ['nullable', 'string', 'max:255'],
            'translations.fa.meta_description' => ['nullable', 'string', 'max:500'],

            'translations.en'                  => ['nullable', 'array'],
            'translations.en.title'            => ['nullable', 'string', 'max:255'],
            'translations.en.client_name'      => ['nullable', 'string', 'max:255'],
            'translations.en.slug'             => ['nullable', 'string', 'max:255'],
            'translations.en.description'      => ['nullable', 'string', 'max:10000'],
            'translations.en.meta_title'       => ['nullable', 'string', 'max:255'],
            'translations.en.meta_description' => ['nullable', 'string', 'max:500'],

            // رسانه‌ها (Media Selector IDs & fallback direct uploads)
            'featured_image_large_id' => ['nullable', 'string'],
            'featured_image_small_id' => ['nullable', 'string'],
            'gallery_ids'             => ['nullable', 'array', 'max:20'],
            'gallery_ids.*'           => ['string'],
            'featured_image_large' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'featured_image_small' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'gallery'              => ['nullable', 'array', 'max:20'],
            'gallery.*'            => ['image', 'mimes:jpeg,png,webp', 'max:5120'],
            'documents'            => ['nullable', 'array'],
            'documents.*'          => ['file', 'mimes:pdf,doc,docx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'translations.fa.title.required' => 'عنوان فارسی نمونه‌کار الزامی است.',
            'status.required'                => 'وضعیت نمونه‌کار الزامی است.',
            'end_date.after_or_equal'        => 'تاریخ پایان باید بعد از تاریخ شروع باشد.',
        ];
    }
}
