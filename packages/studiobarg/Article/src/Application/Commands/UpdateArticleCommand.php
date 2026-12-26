<?php

namespace Studiobarg\Article\Application\Commands;

use Studiobarg\Article\Presentation\Http\Requests\UpdateArticleRequest;
use Studiobarg\Common\Application\Bus\CommandInterface;

final class UpdateArticleCommand implements CommandInterface
{
    public function __construct(
        public string $id,
        public ?string $title = null,
        public ?string $slug = null,
        public ?string $content = null,
        public ?string $published_at = null,
        public ?string $article_type = null,
        public ?string $category_id = null,
        public ?string $author_id = null,
        public ?array $translations = null,
        public ?array $body_delta = null,
        public ?array $body_delta_en = null,
        // ✅ اضافه شدن فیلد تگ‌ها برای پشتیبانی از ویرایش تگ
        public ?array $tags = null,
        public ?array $tagsEn = null,
        public ?string $status = null,
        public ?bool $isFeatured = null,
        public ?array $seoData = null,
        public ?array $relatedServiceIds = null,
        public ?array $relatedPortfolioIds = null,
        public ?string $editorId = null,
        public ?array $localizedFaqs = null,
        public ?int $priority = null,
    ) {}

    public static function fromRequest(UpdateArticleRequest $request, string $id, ?array $translationsOverride = null): self
    {
        $validated = $request->validated();

        // تبدیل رشته JSON به آرایه و پاکسازی امنیتی
        $sanitizer = app(\Studiobarg\Article\Application\Services\EditorJsSanitizer::class);

        $bodyDelta = $validated['body_delta'] ?? null;
        if (is_string($bodyDelta)) {
            $bodyDelta = json_decode($bodyDelta, true);
        }
        if (is_array($bodyDelta) && isset($bodyDelta['blocks'])) {
            $bodyDelta = $sanitizer->sanitize($bodyDelta);
        }

        $bodyDeltaEn = $validated['body_delta_en'] ?? null;
        if (is_string($bodyDeltaEn)) {
            $bodyDeltaEn = json_decode($bodyDeltaEn, true);
        }
        if (is_array($bodyDeltaEn) && isset($bodyDeltaEn['blocks'])) {
            $bodyDeltaEn = $sanitizer->sanitize($bodyDeltaEn);
        }

        $seoData = [
            'fa' => array_filter([
                'meta_title'       => $validated['seo_meta_title'] ?? null,
                'meta_description' => $validated['seo_meta_description'] ?? null,
                'robots'           => $validated['seo_robots'] ?? null,
                'canonical'        => $validated['seo_canonical_url'] ?? null,
            ], fn($v) => $v !== null && $v !== ''),
            'en' => array_filter([
                'meta_title'       => $validated['seo_title_en'] ?? null,
                'meta_description' => $validated['seo_description_en'] ?? null,
                'robots'           => $validated['seo_robots_en'] ?? null,
                'canonical'        => $validated['seo_canonical_url_en'] ?? null,
            ], fn($v) => $v !== null && $v !== ''),
        ];
        // Do not copy Persian canonical/robots to English. A submitted blank
        // canonical clears the override; omission preserves an existing value.
        if (array_key_exists('seo_canonical_url', $validated)) {
            $seoData['fa']['canonical'] = $validated['seo_canonical_url'] ?: null;
        }
        $hasEnglish = filled($validated['title_en'] ?? $validated['translations']['en']['title'] ?? null)
            || !empty($seoData['en']);
        if ($hasEnglish && array_key_exists('seo_canonical_url_en', $validated)) {
            $seoData['en']['canonical'] = $validated['seo_canonical_url_en'] ?: null;
        }
        if ($hasEnglish && array_key_exists('seo_robots_en', $validated)) {
            $seoData['en']['robots'] = $validated['seo_robots_en'] ?: 'index,follow';
        }
        $seoData = array_filter($seoData, fn($d) => !empty($d));

        return new self(
            id: $id,
            title: $validated['title'] ?? null,
            slug: $validated['slug'] ?? null,
            content: $validated['content'] ?? null,
            published_at: $validated['published_at'] ?? null,
            article_type: $validated['article_type'] ?? null,
            category_id: $validated['category_id'] ?? null,
            author_id: $validated['author_id'] ?? null,
            translations: $translationsOverride ?? ($validated['translations'] ?? []),
            body_delta: is_array($bodyDelta) ? $bodyDelta : null,
            body_delta_en: is_array($bodyDeltaEn) ? $bodyDeltaEn : null,
            tags: $validated['tags'] ?? null,
            tagsEn: $validated['tags_en'] ?? null,
            status: null,
            editorId: (string) $request->user()->getAuthIdentifier(),
            isFeatured: array_key_exists('is_featured', $validated) ? (bool) ($validated['is_featured'] ?? false) : null,
            seoData: !empty($seoData) ? $seoData : null,
            relatedServiceIds: isset($validated['related_content_present']) ? ($validated['related_service_ids'] ?? []) : null,
            relatedPortfolioIds: isset($validated['related_content_present']) ? ($validated['related_portfolio_ids'] ?? []) : null,
            localizedFaqs: $request->validatedFaqs(),
            priority: isset($validated['priority']) ? (int) $validated['priority'] : null,
        );
    }
}