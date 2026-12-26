<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Persistence;

use Illuminate\Support\Facades\DB;
use Studiobarg\Tag\Domain\Entities\Tag;
use Studiobarg\Tag\Domain\Entities\TagTranslation;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final class EloquentTagRepository implements TagRepositoryInterface
{
    public function save(Tag $tag): void
    {
        DB::transaction(function () use ($tag) {
            // ایجاد یا آپدیت رکورد اصلی تگ
            $tagModel = TagModel::updateOrCreate(
                ['id' => $tag->getId()]
            );

            // ایجاد یا آپدیت ترجمه‌های تگ
            foreach ($tag->getTranslations() as $locale => $translation) {
                $tagModel->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name'                 => $translation->name,
                        'description'          => $translation->description,
                        'seo_title'            => $translation->seoTitle,
                        'seo_description'      => $translation->seoDescription,
                        'translation_status'   => $translation->translationStatus,
                        'translation_provider' => $translation->translationProvider,
                    ]
                );
            }
        });
    }

    public function findById(string $id): ?Tag
    {
        $tagModel = TagModel::with('translations')->find($id);

        if (! $tagModel) {
            return null;
        }

        $translationsData = [];
        foreach ($tagModel->translations as $tModel) {
            $translationsData[] = new TagTranslation(
                locale: $tModel->locale,
                name: $tModel->name,
                description: $tModel->description,
                seoTitle: $tModel->seo_title,
                seoDescription: $tModel->seo_description,
                translationStatus: $tModel->translation_status ?? 'ready',
                translationProvider: $tModel->translation_provider ?? 'manual'
            );
        }

        // بازسازی موجودیت از روی دیتای دیتابیس بدون تریگر کردن رویداد جدید
        return Tag::reconstitute($id, $translationsData);
    }

    public function delete(string $id): void
    {
        TagModel::where('id', $id)->delete();
    }
}