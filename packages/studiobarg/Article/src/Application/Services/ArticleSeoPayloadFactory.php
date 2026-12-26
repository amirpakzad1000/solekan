<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Studiobarg\Article\Application\DTO\ArticleDTO;

final class ArticleSeoPayloadFactory
{
    /**
     * Returns null when SEO should not be persisted (e.g. draft with no SEO inputs).
     */
    public static function buildIfNeeded(array $data, ArticleDTO $article): ?array
    {
        $status      = (string) ($data['status'] ?? $article->status ?? 'draft');
        $isPublished = $status === 'published';

        $hasAnySeoInput =
            !empty(trim((string) ($data['seo_meta_title'] ?? ''))) ||
            !empty(trim((string) ($data['seo_meta_description'] ?? ''))) ||
            !empty(trim((string) ($data['seo_robots'] ?? ''))) ||
            !empty(trim((string) ($data['seo_canonical_url'] ?? '')));

        if (!$isPublished && !$hasAnySeoInput) {
            return null;
        }

        $title = trim((string) ($article->title ?? ($data['title'] ?? '')));

        $metaTitle = trim((string) ($data['seo_meta_title'] ?? ''));
        $metaTitle = $metaTitle === ''
            ? mb_substr($title, 0, 60)
            : mb_substr($metaTitle, 0, 60);

        $metaDescription = trim((string) ($data['seo_meta_description'] ?? ''));
        if ($metaDescription === '') {
            $metaDescription = self::extractDescriptionFallback($data, $article);
        }
        $metaDescription = mb_substr($metaDescription, 0, 160);

        $robots = trim((string) ($data['seo_robots'] ?? ''));
        if ($robots === '') {
            $robots = 'index,follow';
        }

        $canonical = trim((string) ($data['seo_canonical_url'] ?? ''));
        if ($canonical === '') {
            $canonical = null;
        }

        $context = !empty($data['context']) ? (string) $data['context'] : 'article';

        return array_filter([
            'context'          => $context,
            'slug'             => '',
            'meta_title'       => $metaTitle !== '' ? $metaTitle : null,
            'meta_description' => $metaDescription !== '' ? $metaDescription : null,
            'robots'           => $robots,
            'canonical'        => $canonical,
            'schema_type'      => 'article',
            'is_active'        => true,
        ], static fn ($v) => $v !== null);
    }

    private static function extractDescriptionFallback(array $data, ArticleDTO $article): string
    {
        $candidates = [
            (string) ($data['excerpt'] ?? ''),
            (string) ($data['short_description'] ?? ''),
            (string) ($article->excerpt ?? ''),
            (string) ($data['body'] ?? ''),
            (string) ($article->body ?? ''),
        ];

        foreach ($candidates as $value) {
            $value = trim(self::cleanText($value));
            if ($value !== '') {
                return mb_substr($value, 0, 160);
            }
        }

        $title = trim((string) ($article->title ?? ($data['title'] ?? '')));
        if ($title !== '') {
            return mb_substr("مقاله: {$title}", 0, 160);
        }

        return 'مطالعه مقاله';
    }

    private static function cleanText(string $html): string
    {
        $text = strip_tags($html);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }
}

