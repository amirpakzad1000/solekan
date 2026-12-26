<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Studiobarg\Seo\Domain\Ports\SeoMediaPortInterface;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;

final class MediaModuleSeoMediaAdapter implements SeoMediaPortInterface
{
    public function __construct(
        private readonly NullSeoMediaAdapter $fallback = new NullSeoMediaAdapter(),
    ) {}

    public function resolveImageUrl(mixed $entity): ?string
    {
        if (is_object($entity) && method_exists($entity, 'getFirstMediaUrl')) {
            foreach (['og_image', 'featured', 'cover', 'banner', 'default'] as $collection) {
                try {
                    $url = $entity->getFirstMediaUrl($collection);
                    if (is_string($url) && trim($url) !== '') {
                        return SeoUrlNormalizer::normalizeSeoImageUrl($url);
                    }
                } catch (\Throwable) {
                }
            }
        }

        return $this->fallback->resolveImageUrl($entity);
    }
}
