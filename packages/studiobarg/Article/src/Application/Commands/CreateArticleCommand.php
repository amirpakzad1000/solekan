<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Commands;

use Studiobarg\Article\Presentation\Http\Requests\StoreArticleRequest;
use Studiobarg\Common\Application\Bus\CommandInterface;

final class CreateArticleCommand implements CommandInterface
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly array|string|null $bodyDelta = null,
        public readonly ?string $slug = null,
        public readonly ?string $excerpt = null,
        public readonly ?string $titleEn = null,
        public readonly ?string $slugEn = null,
        public readonly ?string $excerptEn = null,
        public readonly array|string|null $bodyDeltaEn = null,
        public readonly ?string $bodyHtmlEn = null,
        public readonly string $status = 'draft',
        public readonly ?string $categoryId = null,
        public readonly ?string $publishedAt = null,
        public readonly ?string $scheduledAt = null,
        public readonly bool $isFeatured = false,
        public readonly ?string $authorId = null,
        public readonly array $tags = [],
        public readonly array $tagsEn = [],
        public readonly ?string $thumbnail = null,
        public readonly ?string $banner = null,
        public readonly ?array $gallery = null,
        public readonly ?array $translations = null,
        public readonly ?array $seoData = null,
        public readonly ?array $relatedServiceIds = null,
        public readonly ?array $relatedPortfolioIds = null,
        public readonly ?array $localizedFaqs = null,
        public readonly ?int $priority = null,
    ) {}

    public static function fromRequest(StoreArticleRequest $request): self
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
            title: $validated['title'],
            body: $validated['body'],
            bodyDelta: $bodyDelta,
            slug: $validated['slug'] ?? null,
            excerpt: $validated['excerpt'] ?? null,
            titleEn: $validated['title_en'] ?? null,
            slugEn: $validated['slug_en'] ?? null,
            excerptEn: $validated['excerpt_en'] ?? null,
            bodyDeltaEn: $bodyDeltaEn,
            bodyHtmlEn: $validated['body_html_en'] ?? null,
            status: $validated['status'],
            categoryId: $validated['category_id'] ?? null,
            publishedAt: $validated['published_at'] ?? null,
            scheduledAt: $validated['scheduled_at'] ?? null,
            isFeatured: (bool) ($validated['is_featured'] ?? false),
            authorId: auth()->id(),
            tags: $validated['tags'] ?? [],
            tagsEn: $validated['tags_en'] ?? [],
            translations: $validated['translations'] ?? null,
            seoData: !empty($seoData) ? $seoData : null,
            relatedServiceIds: isset($validated['related_content_present']) ? ($validated['related_service_ids'] ?? []) : null,
            relatedPortfolioIds: isset($validated['related_content_present']) ? ($validated['related_portfolio_ids'] ?? []) : null,
            localizedFaqs: $request->validatedFaqs(),
            priority: isset($validated['priority']) ? (int) $validated['priority'] : null,
        );
    }
}
