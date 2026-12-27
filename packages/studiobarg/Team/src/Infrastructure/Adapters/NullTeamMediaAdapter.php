<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Spatie\MediaLibrary\HasMedia;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;

final class NullTeamMediaAdapter implements TeamMediaPortInterface
{
    public function resolveCardImageUrl(?object $model, int $fallbackIndex = 0): string
    {
        if ($model instanceof HasMedia) {
            $media = $model->getFirstMedia('card_image') ?? $model->getFirstMedia('portrait_image');
            if ($media !== null) {
                foreach (['list', 'public', ''] as $conversion) {
                    if ($conversion === '' || $media->hasGeneratedConversion($conversion)) {
                        return $media->getUrl($conversion);
                    }
                }
            }
        }

        $fallback = (string) config('team.default_images.card', '');

        return $fallback !== '' ? asset($fallback) : '';
    }

    public function resolvePortraitImageUrl(?object $model): string
    {
        if ($model instanceof HasMedia) {
            $media = $model->getFirstMedia('portrait_image') ?? $model->getFirstMedia('card_image');
            if ($media !== null) {
                foreach (['public', 'list', ''] as $conversion) {
                    if ($conversion === '' || $media->hasGeneratedConversion($conversion)) {
                        return $media->getUrl($conversion);
                    }
                }
            }
        }

        $fallback = (string) config('team.default_images.portrait', '');

        return $fallback !== '' ? asset($fallback) : '';
    }

    public function attachUploads(?object $model, ?object $cardImage = null, ?object $portraitImage = null): void
    {
        if (! $model instanceof HasMedia) {
            return;
        }

        if ($cardImage !== null) {
            $model->clearMediaCollection('card_image');
            $model->addMedia($cardImage)->toMediaCollection('card_image');
        }

        if ($portraitImage !== null) {
            $model->clearMediaCollection('portrait_image');
            $model->addMedia($portraitImage)->toMediaCollection('portrait_image');
        }
    }

    public function clearMedia(?object $model): void
    {
        if ($model instanceof HasMedia) {
            $model->clearMediaCollection('card_image');
            $model->clearMediaCollection('portrait_image');
        }
    }
}
