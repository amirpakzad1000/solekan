<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Studiobarg\Seo\Domain\Ports\SeoMediaPortInterface;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;

final class NullSeoMediaAdapter implements SeoMediaPortInterface
{
    public function resolveImageUrl(mixed $entity): ?string
    {
        if (!is_object($entity) && !is_array($entity)) {
            return null;
        }

        foreach (['image', 'og_image', 'banner', 'thumbnail', 'featured_image'] as $key) {
            $value = $this->readValue($entity, $key);
            if (is_string($value) && trim($value) !== '') {
                return SeoUrlNormalizer::normalizeSeoImageUrl($value);
            }
        }

        return null;
    }

    private function readValue(mixed $entity, string $key): mixed
    {
        if (is_array($entity)) {
            return $entity[$key] ?? null;
        }

        try {
            if (method_exists($entity, 'getAttribute')) {
                return $entity->getAttribute($key);
            }
        } catch (\Throwable) {
        }

        return $entity->{$key} ?? null;
    }
}
