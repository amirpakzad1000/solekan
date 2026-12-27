<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status')) {
            $this->merge(['status' => (int) $this->input('status')]);
        }

        // Map content.image_id & content.gallery_ids to top-level if needed
        if ($this->has('content.image_id') && !$this->has('image_id')) {
            $this->merge(['image_id' => $this->input('content.image_id')]);
        }
        if ($this->has('content.gallery_ids') && !$this->has('gallery_ids')) {
            $this->merge(['gallery_ids' => $this->input('content.gallery_ids')]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'type'      => ['required', 'string', 'in:text,image,video,gallery,quote,features'],
            'status'    => ['required', 'integer', 'in:0,1'],
            'image'     => ['nullable', 'string', 'max:2048'],
            'video_url' => ['nullable', 'url', 'max:2048'],
            'metadata'  => ['nullable', 'array'],

            // Media Selector IDs (Replacing legacy file inputs)
            'image_id'             => ['nullable', 'string'],
            'content.image_id'     => ['nullable', 'string'],
            'gallery_ids'          => ['nullable', 'array', 'max:20'],
            'gallery_ids.*'        => ['string'],
            'content.gallery_ids'  => ['nullable', 'array', 'max:20'],
            'content.gallery_ids.*'=> ['string'],

            // Sub-images for image section (floating shapes)
            'sub_image_1_id'          => ['nullable', 'string'],
            'sub_image_2_id'          => ['nullable', 'string'],
            'sub_image_3_id'          => ['nullable', 'string'],
            'sub_image_1_source_type' => ['nullable', 'string', 'in:default,url,upload'],
            'sub_image_2_source_type' => ['nullable', 'string', 'in:default,url,upload'],
            'sub_image_3_source_type' => ['nullable', 'string', 'in:default,url,upload'],

            // Video settings & thumbnail media ID
            'video_thumbnail_id'      => ['nullable', 'string'],
            'video_settings'          => ['nullable', 'array'],
            'video_settings.autoplay' => ['nullable', 'boolean'],
            'video_settings.controls' => ['nullable', 'boolean'],
            'video_settings.loop'     => ['nullable', 'boolean'],
            'video_settings.muted'    => ['nullable', 'boolean'],

            // Persian translations (Required)
            'translations'                => ['required', 'array'],
            'translations.fa'             => ['required', 'array'],
            'translations.fa.title'       => ['required', 'string', 'max:255'],
            'translations.fa.content'     => ['nullable', 'string'],
            'translations.fa.description' => ['nullable', 'string'],

            // English translations (Optional)
            'translations.en'             => ['nullable', 'array'],
            'translations.en.title'       => ['nullable', 'string', 'max:255'],
            'translations.en.content'     => ['nullable', 'string'],
            'translations.en.description' => ['nullable', 'string'],
        ];

        if ($this->input('type') === 'image') {
            $rules['metadata.badge']               = ['nullable', 'array'];
            $rules['metadata.badge.fa']            = ['nullable', 'string', 'max:255'];
            $rules['metadata.badge.en']            = ['nullable', 'string', 'max:255'];
            $rules['metadata.sub_image_1']         = ['nullable', 'string', 'max:2048'];
            $rules['metadata.sub_image_2']         = ['nullable', 'string', 'max:2048'];
            $rules['metadata.sub_image_3']         = ['nullable', 'string', 'max:2048'];
            $rules['metadata.stats']               = ['nullable', 'array'];
            $rules['metadata.stats.*.value']       = ['nullable', 'string', 'max:50'];
            $rules['metadata.stats.*.title']       = ['nullable', 'array'];
            $rules['metadata.stats.*.title.fa']    = ['nullable', 'string', 'max:255'];
            $rules['metadata.stats.*.title.en']    = ['nullable', 'string', 'max:255'];
            $rules['metadata.stats.*.description'] = ['nullable', 'array'];
            $rules['metadata.stats.*.description.fa'] = ['nullable', 'string', 'max:500'];
            $rules['metadata.stats.*.description.en'] = ['nullable', 'string', 'max:500'];
        }

        if ($this->input('type') === 'features') {
            $rules['metadata.features']            = ['nullable', 'array'];
            $rules['metadata.features.fa']         = ['nullable', 'array'];
            $rules['metadata.features.fa.*.title'] = ['nullable', 'string', 'max:500'];
            $rules['metadata.features.fa.*.icon']  = ['nullable', 'string', 'max:100'];
            $rules['metadata.features.en']         = ['nullable', 'array'];
            $rules['metadata.features.en.*.title'] = ['nullable', 'string', 'max:500'];
            $rules['metadata.features.en.*.icon']  = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'translations.fa.title.required' => 'عنوان فارسی بخش الزامی است.',
            'type.required'                  => 'نوع بخش الزامی است.',
            'type.in'                        => 'نوع بخش باید یکی از: text, image, video, gallery, quote, features باشد.',
            'status.required'                => 'وضعیت بخش الزامی است.',
            'video_url.url'                  => 'آدرس ویدیو باید URL معتبر باشد.',
            'gallery_ids.max'                => 'حداکثر ۲۰ تصویر برای گالری مجاز است.',
        ];
    }
}
