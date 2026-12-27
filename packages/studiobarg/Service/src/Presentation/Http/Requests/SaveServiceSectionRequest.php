<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\Service\Presentation\Http\Requests\Concerns\ServiceSectionRules;
use Studiobarg\Service\Presentation\Support\ServiceSectionEditorState;

final class SaveServiceSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('service')) ?? false;
    }

    public function rules(): array
    {
        return ServiceSectionRules::single();
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('section.type') === 'image') {
                $ids = $this->input('section.gallery_ids', []);
                $files = $this->file('section.gallery', []);
                if (is_array($ids) && is_array($files) && count($ids) + count($files) > 4) {
                    $validator->errors()->add('section.gallery', 'حداکثر ۴ تصویر برای گالری مجاز است.');
                }
            }
            if ($this->boolean('section.remove_video') && $this->hasFile('section.video')) {
                $validator->errors()->add('section.video', 'برای جایگزینی ویدیو، گزینه حذف فایل فعلی را غیرفعال کنید.');
            }
        });
    }

    /** Only whitelisted fields belonging to the selected type are persisted. */
    public function sectionData(): array
    {
        $raw = $this->validated()['section'];
        $type = $raw['type'];
        $data = ['type' => $type, 'is_active' => (bool) $raw['is_active']];
        $data['translations'] = [];
        foreach (['fa','en'] as $locale) {
            if (!isset($raw['translations'][$locale]) || !is_array($raw['translations'][$locale])) continue;
            $data['translations'][$locale] = array_intersect_key(
                $raw['translations'][$locale],
                array_flip(['title','subtitle','description','button_text','button_link'])
            );
        }
        $settingKeys = match ($type) {
            'text' => ['text_layout'],
            'features' => ['feature_layout','features'],
            'faq' => ['faqs'],
            'portfolio' => ['portfolio_limit'],
            'statistics' => ['statistics'],
            'related_services' => ['related_services_limit','related_service_ids'],
            'related_articles' => ['related_articles_limit'],
            'team' => ['team_member_ids'],
            'testimonials' => ['testimonials'],
            default => [],
        };
        $data['settings'] = array_intersect_key(ServiceSectionEditorState::settings($raw['settings'] ?? []), array_flip($settingKeys));
        if (in_array($type, ['text','image','video','testimonials'], true)) {
            $data['featured_image_id'] = $raw['featured_image_id'] ?? $raw['image_id'] ?? null;
            $data['has_featured_image_input'] = $this->has('section.featured_image_id') || $this->has('section.image_id');
            $data['image'] = $this->file('section.image');
            $data['remove_image'] = $this->boolean('section.remove_image');
        }
        if ($type === 'image') {
            $data['gallery_ids'] = $raw['gallery_ids'] ?? [];
            $data['has_gallery_ids_input'] = true;
            $data['gallery'] = $this->file('section.gallery', []);
            $data['remove_gallery'] = $this->boolean('section.remove_gallery');
        }
        if ($type === 'video') {
            $data['video_url'] = $raw['video_url'] ?? null;
            $data['video'] = $this->file('section.video');
            $data['remove_video'] = $this->boolean('section.remove_video');
        }
        if ($type === 'features') {
            $data['feature_images'] = $this->file('section.feature_images', []);
            $data['remove_feature_images'] = $raw['remove_feature_images'] ?? [];
        }
        return $data;
    }
}
