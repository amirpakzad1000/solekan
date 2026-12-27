<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;

final class MediaModuleTeamMediaAdapter implements TeamMediaPortInterface
{
    public function __construct(
        private readonly PublicMediaUrlResolverInterface $mediaResolver,
        private readonly NullTeamMediaAdapter $fallback,
    ) {}

    public function resolveCardImageUrl(?object $model, int $fallbackIndex = 0): string
    {
        if ($model !== null) {
            $url = $this->mediaResolver->resolveForModel($model, ['card_image', 'portrait_image'], 'list');
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return $this->fallback->resolveCardImageUrl($model, $fallbackIndex);
    }

    public function resolvePortraitImageUrl(?object $model): string
    {
        if ($model !== null) {
            $url = $this->mediaResolver->resolveForModel($model, ['portrait_image', 'card_image'], 'public');
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return $this->fallback->resolvePortraitImageUrl($model);
    }

    public function attachUploads(?object $model, ?object $cardImage = null, ?object $portraitImage = null): void
    {
        $this->fallback->attachUploads($model, $cardImage, $portraitImage);
    }

    public function clearMedia(?object $model): void
    {
        $this->fallback->clearMedia($model);
    }
}
