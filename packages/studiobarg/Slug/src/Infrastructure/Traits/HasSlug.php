<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Traits;

use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Domain\Entities\Slug;

trait HasSlug
{
    /**
     * @param array<string, string> $patternVariables
     */
    public function generateSlug(
        string $source,
        string $locale,
        string $patternType = 'default',
        array $patternVariables = [],
    ): Slug {
        /** @var SlugServiceInterface $service */
        $service = app(SlugServiceInterface::class);

        return $service->generate(new SlugDTO(
            source: $source,
            locale: $locale,
            modelType: static::class,
            modelId: (string) $this->getKey(),
            patternType: $patternType,
            patternVariables: $patternVariables,
        ));
    }

    /**
     * @param array<string, string> $patternVariables
     */
    public function updateSlug(
        string $source,
        string $locale,
        string $patternType = 'default',
        array $patternVariables = [],
    ): Slug {
        /** @var SlugServiceInterface $service */
        $service = app(SlugServiceInterface::class);

        return $service->update(new SlugDTO(
            source: $source,
            locale: $locale,
            modelType: static::class,
            modelId: (string) $this->getKey(),
            patternType: $patternType,
            patternVariables: $patternVariables,
        ));
    }

    public function getSlugForLocale(string $locale): ?Slug
    {
        /** @var SlugServiceInterface $service */
        $service = app(SlugServiceInterface::class);

        return $service->findByModel(static::class, (string) $this->getKey(), $locale);
    }

    public function deleteAllSlugs(): void
    {
        /** @var SlugServiceInterface $service */
        $service = app(SlugServiceInterface::class);

        $service->deleteByModel(static::class, (string) $this->getKey());
    }
}
