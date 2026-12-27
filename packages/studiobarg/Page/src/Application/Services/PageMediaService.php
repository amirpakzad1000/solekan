<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Services;

use Illuminate\Http\UploadedFile;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;

final class PageMediaService
{
    /**
     * Synchronize all media (hero, gallery, and section images) for a page.
     *
     * @param EloquentPage $pageModel
     * @param array<string, mixed> $extraData
     */
    public function syncMedia(EloquentPage $pageModel, array $extraData): void
    {
        $hasMediaKeys = isset($extraData['hero'])
            || !empty($extraData['remove_hero'])
            || !empty($extraData['gallery'])
            || !empty($extraData['remove_gallery_ids'])
            || !empty($extraData['about_section_images'])
            || !empty($extraData['remove_about_section_images']);

        if (!$hasMediaKeys) {
            return;
        }

        // 1. Hero
        if (!empty($extraData['remove_hero'])) {
            $pageModel->clearMediaCollection('hero');
        }

        if (isset($extraData['hero']) && $extraData['hero'] instanceof UploadedFile && $extraData['hero']->isValid()) {
            $pageModel->clearMediaCollection('hero');
            $pageModel->addMedia($extraData['hero'])->toMediaCollection('hero');
        }

        // 2. Gallery removals
        if (!empty($extraData['remove_gallery_ids']) && is_array($extraData['remove_gallery_ids'])) {
            foreach ($extraData['remove_gallery_ids'] as $mediaId) {
                $media = $pageModel->getMedia('gallery')->firstWhere('id', $mediaId);
                if ($media !== null) {
                    $media->delete();
                }
            }
        }

        // 3. Gallery additions
        if (!empty($extraData['gallery']) && is_array($extraData['gallery'])) {
            foreach ($extraData['gallery'] as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $pageModel->addMedia($file)->toMediaCollection('gallery');
                }
            }
        }

        // 4. Section Images removals
        if (!empty($extraData['remove_about_section_images']) && is_array($extraData['remove_about_section_images'])) {
            foreach (EloquentPage::ABOUT_SECTION_COLLECTIONS as $key) {
                if (!empty($extraData['remove_about_section_images'][$key])) {
                    $pageModel->clearMediaCollection($key);
                }
            }
        }

        // 5. Section Images additions
        if (!empty($extraData['about_section_images']) && is_array($extraData['about_section_images'])) {
            foreach (EloquentPage::ABOUT_SECTION_COLLECTIONS as $key) {
                $file = $extraData['about_section_images'][$key] ?? null;
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $pageModel->clearMediaCollection($key);
                    $pageModel->addMedia($file)->toMediaCollection($key);
                }
            }
        }

        $pageModel->touch();
    }
}

