<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Repositories;

use Studiobarg\Category\Infrastructure\Models\CategoryTranslationModel;

final class CategoryTranslationRepository
{
    public function upsert(string $categoryId, string $locale, array $fields): void
    {
        $translation = CategoryTranslationModel::firstOrNew([
            'category_id' => $categoryId,
            'locale' => $locale,
        ]);
        if (array_key_exists('name', $fields) || !$translation->exists) {
            $translation->name = (string) ($fields['name'] ?? '');
        }
        if (array_key_exists('description', $fields)) {
            $translation->description = $fields['description'];
        }
        $translation->save();
    }

    public function deleteForCategory(string $categoryId): void
    {
        CategoryTranslationModel::query()
            ->where('category_id', $categoryId)
            ->delete();
    }
}
