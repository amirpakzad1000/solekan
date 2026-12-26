<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Repositories;

use Studiobarg\Article\Application\Actions\SyncArticleSlugsAction;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;

final class ArticleTranslationRepository
{
    private const ALLOWED_FIELDS = [
        'title',
        'slug',
        'body_html',
        'body_delta',
        'excerpt',
        'short_description',
        'translation_status',
        'translation_provider',
    ];

    public function upsert(string $articleId, string $locale, array $fields): void
    {
        $payload = array_intersect_key($fields, array_flip(self::ALLOWED_FIELDS));

        if ($payload === []) {
            return;
        }

        if (isset($payload['body']) && ! isset($payload['body_html'])) {
            $payload['body_html'] = $payload['body'];
            unset($payload['body']);
        }

        $rawSlug = $payload['slug'] ?? null;
        // Unset slug from payload because article_translations table stores content,
        // while routing slugs live centrally in the `slugs` table.
        unset($payload['slug']);

        ArticleTranslationModel::updateOrCreate(
            [
                'article_id' => $articleId,
                'locale'     => $locale,
            ],
            $payload,
        );

        // Keep central `slugs` table synchronized with this translation's slug
        if (!empty($rawSlug) || !empty($payload['title'])) {
            app(\Studiobarg\Article\Application\Services\ArticleSlugService::class)->syncSlugs($articleId, [
                $locale => [
                    'title' => $payload['title'] ?? null,
                    'slug'  => $rawSlug,
                ],
            ]);
        }
    }
}


