<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Adapters;

use Illuminate\Http\UploadedFile;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

/**
 * Optional Media-module / Spatie Media table bridge with standalone Storage fallback.
 * Does not require SettingModel to implement Spatie's HasMedia interface.
 */
final class MediaModuleSettingsMediaAdapter implements SettingsMediaPortInterface
{
    public function __construct(
        private readonly StorageSettingsMediaAdapter $storageFallback,
    ) {}

    public function resolveUrl(Setting $setting): ?string
    {
        $payloadUrl = $this->storageFallback->resolveUrl($setting);
        if ($payloadUrl !== null) {
            return $payloadUrl;
        }

        // Backward compatibility: check legacy Spatie media records if Spatie Media model exists
        if (
            $setting->getId() !== null
            && class_exists(\Spatie\MediaLibrary\MediaCollections\Models\Media::class)
        ) {
            try {
                /** @var \Spatie\MediaLibrary\MediaCollections\Models\Media|null $media */
                $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::query()
                    ->where('model_type', SettingModel::class)
                    ->where('model_id', $setting->getId())
                    ->where('collection_name', 'settings')
                    ->latest('id')
                    ->first();

                if ($media !== null) {
                    $url = $media->getUrl();
                    if (is_string($url) && trim($url) !== '' && (new \Studiobarg\Settings\Domain\Services\SettingDomainService())->isSafeUrl($url)) {
                        return $url;
                    }
                }
            } catch (\Throwable) {
                // Media table may not exist in minimal/standalone contexts
            }
        }

        return null;
    }

    public function storeAsset(Setting $setting, UploadedFile $file): array
    {
        return $this->storageFallback->storeAsset($setting, $file);
    }

    public function deleteAsset(Setting $setting): void
    {
        $this->storageFallback->deleteAsset($setting);

        if (is_array($setting->getPayload()) && isset($setting->getPayload()['path'])) {
            return;
        }

        if (
            $setting->getId() !== null
            && class_exists(\Spatie\MediaLibrary\MediaCollections\Models\Media::class)
        ) {
            try {
                \Spatie\MediaLibrary\MediaCollections\Models\Media::query()
                    ->where('model_type', SettingModel::class)
                    ->where('model_id', $setting->getId())
                    ->where('collection_name', 'settings')
                    ->get()
                    ->each->delete();
            } catch (\Throwable) {
                // Ignore if media table is absent
            }
        }
    }
}
