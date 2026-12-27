<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Studiobarg\Service\Presentation\Support\ServiceSectionPresentation;

final class ServiceSectionRules
{
    /** Identical content validation for full and independent section writes. */
    public static function full(): array
    {
        $rules = [];
        $rules['sections.*.type'] = ['required_with:sections', 'string', 'max:50'];

        $rules['sections.*.settings'] = ['nullable', 'array'];
        $rules['sections.*.settings.text_layout'] = ['nullable', Rule::in(array_keys(ServiceSectionPresentation::TEXT_LAYOUTS))];
        $rules['sections.*.settings.feature_layout'] = ['nullable', Rule::in(array_keys(ServiceSectionPresentation::FEATURE_LAYOUTS))];
        $rules['sections.*.settings.portfolio_limit'] = ['nullable', 'integer', 'between:1,9'];
        $rules['sections.*.settings.statistics'] = ['nullable', 'array', 'max:8'];
        $rules['sections.*.settings.statistics.*'] = ['array'];
        $rules['sections.*.settings.statistics.*.source'] = ['nullable', Rule::in(array_keys(ServiceSectionPresentation::STATISTIC_SOURCES))];
        $rules['sections.*.settings.related_services_limit'] = ['nullable', 'integer', 'between:1,6'];
        $rules['sections.*.settings.related_articles_limit'] = ['nullable', 'integer', 'between:1,6'];
        $rules['sections.*.settings.related_service_ids'] = ['nullable', 'array', 'max:6'];
        $rules['sections.*.settings.related_service_ids.*'] = ['required', 'uuid', 'exists:services,id'];
        $rules['sections.*.settings.team_member_ids'] = ['nullable', 'array', 'max:8'];
        $rules['sections.*.settings.team_member_ids.*'] = ['required', 'string', 'max:64'];
        $rules['sections.*.settings.testimonials'] = ['nullable', 'array', 'max:8'];
        $rules['sections.*.settings.testimonials.*'] = ['array'];
        $rules['sections.*.settings.testimonials.*.is_approved'] = ['nullable', 'boolean'];
        $rules['sections.*.settings.testimonials.*.rating'] = ['nullable', 'integer', 'between:1,5'];
        $rules['sections.*.settings.testimonials.*.source_url'] = ['nullable', 'string', 'max:2048', 'url:http,https'];
        foreach (['fa', 'en'] as $lang) {
            $rules["sections.*.settings.testimonials.*.{$lang}"] = ['nullable', 'array'];
            $rules["sections.*.settings.testimonials.*.{$lang}.name"] = ['nullable', 'string', 'max:160'];
            $rules["sections.*.settings.testimonials.*.{$lang}.position"] = ['nullable', 'string', 'max:200'];
            $rules["sections.*.settings.testimonials.*.{$lang}.quote"] = ['nullable', 'string', 'max:2000'];
        }
        foreach (['fa', 'en'] as $lang) {
            $rules["sections.*.settings.statistics.*.{$lang}"] = ['nullable', 'array'];
            $rules["sections.*.settings.statistics.*.{$lang}.value"] = ['nullable', 'string', 'max:80'];
            $rules["sections.*.settings.statistics.*.{$lang}.label"] = ['nullable', 'string', 'max:120'];
            $rules["sections.*.settings.statistics.*.{$lang}.description"] = ['nullable', 'string', 'max:255'];
        }

        $rules['sections.*.settings.features'] = ['nullable', 'array'];
        $rules['sections.*.settings.features.*.image'] = ['nullable', 'string'];
        $rules['sections.*.settings.features.*.image_id'] = ['nullable', 'string'];
        // Farsi
        $rules['sections.*.settings.features.*.fa'] = ['nullable', 'array'];
        $rules['sections.*.settings.features.*.fa.title'] = ['nullable', 'string', 'max:255'];
        $rules['sections.*.settings.features.*.fa.step_title'] = ['nullable', 'string', 'max:255'];
        $rules['sections.*.settings.features.*.fa.description'] = ['nullable', 'string'];
        // English
        $rules['sections.*.settings.features.*.en'] = ['nullable', 'array'];
        $rules['sections.*.settings.features.*.en.title'] = ['nullable', 'string', 'max:255'];
        $rules['sections.*.settings.features.*.en.step_title'] = ['nullable', 'string', 'max:255'];
        $rules['sections.*.settings.features.*.en.description'] = ['nullable', 'string'];
        // Fallback
        $rules['sections.*.settings.features.*.title'] = ['nullable', 'string', 'max:255'];
        $rules['sections.*.settings.features.*.description'] = ['nullable', 'string'];
        // Images
        $rules['sections.*.feature_images'] = ['nullable', 'array'];
        $rules['sections.*.feature_images.*'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'];
        $rules['sections.*.remove_feature_images'] = ['nullable', 'array'];
        $rules['sections.*.remove_feature_images.*'] = ['nullable', 'boolean'];

        $rules['sections.*.settings.faqs'] = ['nullable', 'array'];

        $rules['sections.*.settings.faqs.*.q'] = ['nullable', 'string', 'max:500'];

        $rules['sections.*.settings.faqs.*.a'] = ['nullable', 'string'];
        foreach (['fa', 'en'] as $locale) {
            $rules["sections.*.settings.faqs.*.{$locale}"] = ['nullable', 'array'];
            $rules["sections.*.settings.faqs.*.{$locale}.q"] = ['nullable', 'string', 'max:500'];
            $rules["sections.*.settings.faqs.*.{$locale}.a"] = ['nullable', 'string'];
        }

        $rules['sections.*.order'] = ['nullable', 'integer', 'min:0'];

        $rules['sections.*.is_active'] = ['nullable', 'boolean'];



        $rules['sections.*.image'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

        $rules['sections.*.featured_image_id'] = ['nullable', 'string'];

        $rules['sections.*.image_id'] = ['nullable', 'string'];

        $rules['sections.*.remove_image'] = ['nullable', 'boolean'];

        $rules['sections.*.video'] = ['nullable', 'file', 'mimes:mp4,mov,ogg,qt,webm', 'max:51200'];

        $rules['sections.*.remove_video'] = ['nullable', 'boolean'];

        $rules['sections.*.gallery'] = ['nullable', 'array', 'max:4'];

        $rules['sections.*.gallery.*'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

        $rules['sections.*.gallery_ids'] = ['nullable', 'array', 'max:4'];

        $rules['sections.*.gallery_ids.*'] = ['string'];

        $rules['sections.*.remove_gallery'] = ['nullable', 'boolean'];

        $rules['sections.*.video_url'] = ['nullable', 'url', 'max:2048'];



        $rules['sections.*.translations.fa.title'] = ['required_with:sections', 'string', 'max:255'];

        $rules['sections.*.translations.fa.subtitle'] = ['nullable', 'string', 'max:255'];

        $rules['sections.*.translations.fa.description'] = ['nullable', 'string'];

        $rules['sections.*.translations.fa.button_text'] = ['nullable', 'string', 'max:255'];

        $rules['sections.*.translations.fa.button_link'] = ['nullable', 'string', 'max:255'];



        $rules['sections.*.translations.en.title'] = ['nullable', 'string', 'max:255'];

        $rules['sections.*.translations.en.subtitle'] = ['nullable', 'string', 'max:255'];

        $rules['sections.*.translations.en.description'] = ['nullable', 'string'];

        $rules['sections.*.translations.en.button_text'] = ['nullable', 'string', 'max:255'];

        $rules['sections.*.translations.en.button_link'] = ['nullable', 'string', 'max:255'];
        return $rules;
    }

    public static function single(): array
    {
        $rules = [
            'section' => ['required','array'],
            'sections_revision' => ['required','string','size:64','regex:/^[a-f0-9]{64}$/'],
            'section_end' => ['required','in:1'],
        ];
        foreach (self::full() as $key => $rule) {
            $rules[str_replace('sections.*.', 'section.', $key)] = array_map(
                static fn ($value) => $value === 'required_with:sections' ? 'required' : $value, $rule
            );
        }
        $rules['section.type'] = ['required','string',Rule::in(array_keys(ServiceSectionPresentation::TYPES))];
        $rules['section.is_active'] = ['required','boolean'];
        $rules['section.translations'] = ['required','array:fa,en'];
        $rules['section.translations.fa'] = ['required','array'];
        $rules['section.translations.en'] = ['nullable','array'];
        $rules['section.settings.features.*'] = ['array'];
        $rules['section.settings.faqs.*'] = ['array'];
        // IDs & ordering are server-controlled on this route.
        $rules['section.id'] = ['prohibited'];
        $rules['section.order'] = ['prohibited'];
        return $rules;
    }
}
