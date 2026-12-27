<?php

declare(strict_types=1);

namespace Studiobarg\Team\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id'          => ['nullable', 'string', 'max:64'],
            'department'       => ['nullable', 'string', 'max:64'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:80'],
            'email'            => ['nullable', 'email', 'max:191'],
            'phone'            => ['nullable', 'string', 'max:50'],
            'is_featured'      => ['sometimes', 'boolean'],
            'is_active'        => ['sometimes', 'boolean'],
            'sort_order'       => ['nullable', 'integer', 'min:-9999', 'max:9999'],

            'social_links'           => ['nullable', 'array'],
            'social_links.linkedin'  => ['nullable', 'url', 'max:500'],
            'social_links.github'    => ['nullable', 'url', 'max:500'],
            'social_links.twitter'   => ['nullable', 'url', 'max:500'],
            'social_links.instagram' => ['nullable', 'url', 'max:500'],
            'social_links.website'   => ['nullable', 'url', 'max:500'],

            'translations'                    => ['required', 'array', 'min:1'],
            'translations.*.name'             => ['nullable', 'string', 'max:191'],
            'translations.*.position'         => ['nullable', 'string', 'max:191'],
            'translations.*.department_label' => ['nullable', 'string', 'max:191'],
            'translations.*.short_bio'        => ['nullable', 'string', 'max:2000'],
            'translations.*.bio_title'        => ['nullable', 'string', 'max:255'],
            'translations.*.biography'        => ['nullable', 'string', 'max:50000'],
            'translations.*.skills_heading'   => ['nullable', 'string', 'max:255'],
            'translations.*.skills_summary'   => ['nullable', 'string', 'max:5000'],

            'translations.fa.name'     => ['required_without:translations.en.name', 'nullable', 'string', 'max:191'],
            'translations.en.name'     => ['required_without:translations.fa.name', 'nullable', 'string', 'max:191'],
            'translations.fa.position' => ['required_without:translations.en.position', 'nullable', 'string', 'max:191'],
            'translations.en.position' => ['required_without:translations.fa.position', 'nullable', 'string', 'max:191'],

            'skills'              => ['nullable', 'array', 'max:30'],
            'skills.*.title_fa'   => ['nullable', 'string', 'max:191'],
            'skills.*.title_en'   => ['nullable', 'string', 'max:191'],
            'skills.*.percentage' => ['required_with:skills.*', 'integer', 'min:0', 'max:100'],
            'skills.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],

            'experiences'                => ['nullable', 'array', 'max:30'],
            'experiences.*.company_fa'   => ['nullable', 'string', 'max:191'],
            'experiences.*.company_en'   => ['nullable', 'string', 'max:191'],
            'experiences.*.role_fa'      => ['nullable', 'string', 'max:191'],
            'experiences.*.role_en'      => ['nullable', 'string', 'max:191'],
            'experiences.*.period_label' => ['nullable', 'string', 'max:100'],
            'experiences.*.sort_order'   => ['nullable', 'integer', 'min:0', 'max:999'],

            'card_image'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'portrait_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sanitizedTranslations(): array
    {
        $raw = (array) $this->input('translations', []);
        $clean = [];

        foreach ($raw as $locale => $payload) {
            if (! is_string($locale) || ! is_array($payload)) {
                continue;
            }
            $clean[$locale] = [
                'name'             => $this->stripUnsafeText((string) ($payload['name'] ?? '')),
                'position'         => $this->stripUnsafeText((string) ($payload['position'] ?? '')),
                'department_label' => isset($payload['department_label']) ? $this->stripUnsafeText((string) $payload['department_label']) : null,
                'short_bio'        => isset($payload['short_bio']) ? $this->stripUnsafeText((string) $payload['short_bio']) : null,
                'bio_title'        => isset($payload['bio_title']) ? $this->stripUnsafeText((string) $payload['bio_title']) : null,
                'biography'        => isset($payload['biography']) ? $this->stripUnsafeHtml((string) $payload['biography']) : null,
                'skills_heading'   => isset($payload['skills_heading']) ? $this->stripUnsafeText((string) $payload['skills_heading']) : null,
                'skills_summary'   => isset($payload['skills_summary']) ? $this->stripUnsafeText((string) $payload['skills_summary']) : null,
            ];
        }

        return $clean;
    }

    private function stripUnsafeText(string $value): string
    {
        $withoutScripts = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value);

        return trim(strip_tags($withoutScripts));
    }

    private function stripUnsafeHtml(string $value): string
    {
        $withoutScripts = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value);

        return trim(strip_tags($withoutScripts, '<p><br><strong><em><ul><ol><li><h3><h4>'));
    }
}
