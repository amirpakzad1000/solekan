<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Http\Requests\Concerns;

trait ServiceFormRequestTrait
{
    /**
     * Prepare translations (Editor.js JSON normalization) and plans before validation.
     */
    protected function prepareServiceInputs(): void
    {
        if ($this->exists('service_plans_json')) {
            $payload = $this->input('service_plans_json');
            $plans = is_string($payload) ? json_decode($payload, true) : null;

            $this->merge([
                'plans' => is_array($plans) ? $plans : [],
            ]);
        }

        $plans = $this->input('plans');
        if (is_array($plans)) {
            foreach ($plans as &$plan) {
                if (!is_array($plan) || !is_array($plan['translations'] ?? null)) continue;
                $en = $plan['translations']['en'] ?? null;
                if (is_array($en) && ($en['title'] ?? '') === '' && ($en['description'] ?? '') === ''
                    && ($en['button_text'] ?? '') === '' && empty($en['features'])) {
                    unset($plan['translations']['en']);
                }
            }
            unset($plan);
            $this->merge(['plans' => $plans]);
        }

        $translations = $this->input('translations');
        if (!is_array($translations)) {
            return;
        }

        // Normalize array-encoded Editor.js descriptions into JSON strings
        foreach ($translations as $locale => $trans) {
            if (is_array($trans) && isset($trans['description']) && is_array($trans['description'])) {
                $translations[$locale]['description'] = json_encode($trans['description'], JSON_UNESCAPED_UNICODE) ?: '';
            }
        }

        // Remove empty optional English translation (including empty Editor.js skeleton payloads)
        if (isset($translations['en']) && is_array($translations['en'])) {
            $enTitle = trim((string) ($translations['en']['title'] ?? ''));
            $enDesc = $translations['en']['description'] ?? '';

            if ($enTitle === '' && $this->isEditorJsOrHtmlEmpty(is_string($enDesc) ? $enDesc : '')) {
                unset($translations['en']);
            }
        }

        // If FA description is an empty Editor.js payload (e.g. only blank paragraph), treat as empty string for required rule
        if (isset($translations['fa']['description']) && is_string($translations['fa']['description'])) {
            if ($this->isEditorJsOrHtmlEmpty($translations['fa']['description'])) {
                $translations['fa']['description'] = '';
            }
        }

        $this->merge(['translations' => $translations]);
    }

    /** Prevent a malformed plan payload from being interpreted as an empty replacement list. */
    protected function planJsonValidationRules(): array
    {
        return [
            'service_plans_json' => ['sometimes', 'required', 'string', 'json', function ($attribute, $value, $fail) {
                if (!is_string($value) || !is_array(json_decode($value))) {
                    $fail('اطلاعات پلن‌ها باید یک فهرست معتبر JSON باشد.');
                }
            }],
            'plans.*.translations.*.button_text' => ['nullable', 'string', 'max:255'],
            'plans.*' => ['array'],
            'plans.*.discounted_price' => ['nullable', 'numeric'],
            'plans.*.is_active' => ['nullable', 'boolean'],
            'plans.*.is_contact_for_price' => ['nullable', 'boolean'],
            'plans.*.is_recommended' => ['nullable', 'boolean'],
            'plans.*.translations' => ['required', 'array'],
            'plans.*.translations.*' => ['array'],
            'plans.*.translations.fa.title' => ['required', 'string', 'max:255'],
            'plans.*.translations.*.description' => ['nullable', 'string'],
            'plans.*.translations.*.features.*.feature_key' => ['nullable', 'string', 'regex:/^[a-z][a-z0-9_-]{0,63}$/D'],
        ];
    }

    /** Reject a truncated editor submission instead of deleting omitted sections. */
    protected function sectionEditorValidationRules(): array
    {
        return [
            'sections_editor_count' => [
                'required_with:sections_editor_end', 'nullable', 'integer', 'min:0',
                function ($attribute, $value, $fail): void {
                    if (!\Studiobarg\Service\Presentation\Support\ServiceSectionEditorState::complete(
                        $value, $this->input('sections_editor_end'), $this->input('sections')
                    )) {
                        $fail('اطلاعات سکشن‌ها کامل ارسال نشده است. محدودیت max_input_vars و post_max_size را بررسی کنید.');
                    }
                },
            ],
            'sections_editor_end' => ['required_with:sections_editor_count', 'nullable', 'in:1'],
        ];
    }

    /**
     * Shared validation rules for the bilingual Service Hero section & image selectors.
     *
     * @return array<string, array<int, string>>
     */
    protected function heroValidationRules(): array
    {
        return [
            'hero_image_id'                      => ['nullable', 'string'],
            'hero_image_2_id'                    => ['nullable', 'string'],
            'hero_image_3_id'                    => ['nullable', 'string'],
            'translations.*.hero'                => ['nullable', 'array'],
            'translations.*.hero.badge'          => ['nullable', 'string', 'max:120'],
            'translations.*.hero.title'          => ['nullable', 'string', 'max:255'],
            'translations.*.hero.description'    => ['nullable', 'string', 'max:2000'],
            'translations.*.hero.features_text'  => ['nullable', 'string', 'max:2000'],
            'translations.*.hero.button_text'    => ['nullable', 'string', 'max:120'],
            'translations.*.hero.button_link'    => ['nullable', 'string', 'max:2048'],
            'translations.*.hero.stats_title'    => ['nullable', 'string', 'max:150'],
            'translations.*.hero.stats_number'   => ['nullable', 'string', 'max:40'],
            'translations.*.hero.stats_subtitle' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * Determine whether a description value (Editor.js JSON or HTML/plain text) is effectively empty.
     */
    protected function isEditorJsOrHtmlEmpty(?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return true;
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded) && array_key_exists('blocks', $decoded)) {
            $blocks = is_array($decoded['blocks']) ? $decoded['blocks'] : [];
            if (empty($blocks)) {
                return true;
            }

            foreach ($blocks as $block) {
                if (!is_array($block)) {
                    continue;
                }
                $type = $block['type'] ?? '';
                $data = is_array($block['data'] ?? null) ? $block['data'] : [];

                if ($type === 'delimiter') {
                    return false;
                }
                if ($type === 'image' && (!empty($data['file']['url']) || !empty($data['url']) || !empty($data['file']['id']) || !empty($data['mediaId']))) {
                    return false;
                }
                if ($type === 'twoCol') {
                    $text = trim(strip_tags((string) ($data['text'] ?? '')));
                    if ($text !== '' || !empty($data['url']) || !empty($data['mediaId'])) {
                        return false;
                    }
                    continue;
                }
                if ($type === 'gallery' && !empty($data['items'])) {
                    return false;
                }
                if ($type === 'table' && !empty($data['content'])) {
                    foreach ((array) $data['content'] as $row) {
                        foreach ((array) $row as $cell) {
                            if (trim(strip_tags((string) $cell)) !== '') {
                                return false;
                            }
                        }
                    }
                    continue;
                }
                if ($type === 'list' && !empty($data['items'])) {
                    foreach ((array) $data['items'] as $item) {
                        $str = is_array($item) ? (string) ($item['content'] ?? '') : (string) $item;
                        if (trim(strip_tags($str)) !== '') {
                            return false;
                        }
                    }
                    continue;
                }

                if (trim(strip_tags((string) ($data['text'] ?? ''))) !== '') {
                    return false;
                }
            }

            return true;
        }

        // Legacy HTML: consider empty only if no visible text and no media tags
        if (preg_match('/<(img|iframe|video|figure)\b/i', $trimmed)) {
            return false;
        }

        return trim(strip_tags($trimmed)) === '';
    }
}
