<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Services;

use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

/**
 * Infrastructure implementation of MediaUrlResolverInterface.
 * All URL generation goes through here — no module may call
 * MediaModel::getUrl() directly outside this class.
 */
final class SpatieUrlResolver implements MediaUrlResolverInterface
{
    private const PUBLIC_CONVERSION_ORDER = ['public', 'list', 'preview'];

    public function resolve(string $mediaId, string $conversion = ''): string
    {
        $model = MediaModel::find($mediaId);

        if ($model === null) {
            return $this->placeholder();
        }

        return $model->getUrl($conversion);
    }

    public function resolveTemporary(string $mediaId, int $ttlSeconds = 3600): string
    {
        $model = MediaModel::find($mediaId);

        if ($model === null) {
            return $this->placeholder();
        }

        // Use Laravel's temporaryUrl for private disks; fall back to public URL.
        try {
            return \Illuminate\Support\Facades\Storage::disk($model->disk)
                ->temporaryUrl($model->getPathRelativeToRoot(), now()->addSeconds($ttlSeconds));
        } catch (\Throwable) {
            return $model->getUrl();
        }
    }

    public function resolvePublic(string $mediaId, string $preferredConversion = 'public'): string
    {
        $model = MediaModel::find($mediaId);

        if ($model === null) {
            return $this->placeholder();
        }

        $order = $preferredConversion !== 'public'
            ? array_unique(array_merge([$preferredConversion], self::PUBLIC_CONVERSION_ORDER))
            : self::PUBLIC_CONVERSION_ORDER;

        foreach ($order as $name) {
            if ($model->hasGeneratedConversion($name)) {
                return $model->getUrl($name);
            }
        }

        if (method_exists($model, 'getWebpUrl')) {
            $webp = $model->getWebpUrl();
            if ($webp !== '') {
                return $webp;
            }
        }

        try {
            $origUrl = $model->getUrl();
            if ($origUrl !== '') {
                return $origUrl;
            }
        } catch (\Throwable) {}

        return $this->placeholder();
    }

    public function resolveWebp(string $mediaId, string $conversion = ''): string
    {
        $model = MediaModel::find($mediaId);

        if ($model === null) {
            return $this->placeholder();
        }

        return $model->getWebpUrl($conversion);
    }

    private function placeholder(): string
    {
        return (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
    }
}
