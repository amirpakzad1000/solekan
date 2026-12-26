<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', TagModel::class);
    }

    protected function prepareForValidation(): void
    {
        $translations = $this->input('translations', []);
        if (!is_array($translations)) {
            return;
        }

        // Preserve the legacy bilingual inputs, but let the validator reject malformed nested data.
        foreach (['fa', 'en'] as $locale) {
            if (isset($translations[$locale]) && !is_array($translations[$locale])) {
                continue;
            }
            foreach (['name', 'description'] as $field) {
                $flat = $field . '_' . $locale;
                if ($this->has($flat) && empty($translations[$locale][$field])) {
                    $translations[$locale][$field] = $this->input($flat);
                }
            }
        }

        // Secondary locale fields left entirely empty are optional.
        foreach ($translations as $locale => $fields) {
            if (!is_array($fields)) {
                continue;
            }
            $hasContent = false;
            foreach ($fields as $value) {
                if ($value !== null && (!is_string($value) || trim($value) !== '')) {
                    $hasContent = true;
                    break;
                }
            }
            if (!$hasContent) {
                unset($translations[$locale]);
            }
        }

        $this->merge(['translations' => $translations]);
    }

    public function rules(TagSlugPortInterface $slugPort): array
    {
        $tagId = $this->route('id') ?? $this->route('tag');
        $excludeId = is_object($tagId) ? (string) ($tagId->id ?? '') : (string) $tagId;

        return [
            'name_fa'                        => ['sometimes', 'nullable', 'string', 'max:191'],
            'name_en'                        => ['sometimes', 'nullable', 'string', 'max:191'],
            'translations'                   => ['required', 'array:' . implode(',', (array) config('tag.locales', ['fa', 'en'])), 'min:1'],
            'translations.*'                 => ['required', 'array:name,slug,description,seo_title,seo_description'],
            'translations.*.name'            => ['required', 'string', 'max:191'],
            'translations.*.slug'            => [
                'nullable',
                'string',
                'max:191',
                function (string $attribute, mixed $value, \Closure $fail) use ($slugPort, $excludeId): void {
                    if (!is_string($value) || trim($value) === '') {
                        return;
                    }
                    $parts = explode('.', $attribute);
                    $locale = $parts[1] ?? (string) app()->getLocale();
                    if (!$slugPort->isSlugAvailable($value, $locale, $excludeId !== '' ? $excludeId : null)) {
                        $fail(__('tag::tag.validation.slug_unique'));
                    }
                },
            ],
            'translations.*.description'     => ['nullable', 'string'],
            'translations.*.seo_title'       => ['nullable', 'string', 'max:191'],
            'translations.*.seo_description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'translations.required'        => __('tag::tag.validation.name_required'),
            'translations.min'             => __('tag::tag.validation.name_required'),
            'translations.*.name.required' => __('tag::tag.validation.name_required'),
            'translations.*.name.max'      => __('tag::tag.validation.name_max'),
            'translations.*.slug.max'      => __('tag::tag.validation.slug_max'),
        ];
    }
}
