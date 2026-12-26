<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Repositories;

use Illuminate\Support\Facades\Schema;
use Studiobarg\Article\Infrastructure\Models\TagTranslation;

final class TagTranslationRepository
{
    public function upsert(string $tagId, string $locale, array $data): void
    {
        if (!Schema::hasTable('tag_translations')) {
            return;
        }
        $allowed = ['name', 'description', 'seo_title', 'seo_description'];
        $payload = array_intersect_key($data, array_flip($allowed));
        $payload['locale'] = $locale;
        $payload['tag_id'] = $tagId;
        TagTranslation::updateOrCreate(
            [
                'tag_id' => $tagId,
                'locale' => $locale,
            ],
            $payload
        );
    }
}