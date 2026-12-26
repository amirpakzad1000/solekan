<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Factories;

use Illuminate\Support\Str;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Entities\SlugHistory;
use Studiobarg\Seo\Domain\ValueObjects\CanonicalUrl;
use Studiobarg\Seo\Domain\ValueObjects\MetaDescription;
use Studiobarg\Seo\Domain\ValueObjects\MetaTitle;

class SeoFactory
{
    public function createFromDto(CreateSeoDto $dto): SeoMeta
    {
        $seoMeta = new SeoMeta(
            id: (string) Str::uuid(),
            seoableId: $dto->seoableId,
            seoableType: $dto->seoableType,
            context: $dto->context,
            slug: $dto->slug,
            locale: $dto->locale
        );

        if ($dto->metaTitle !== null) {
            $seoMeta->setMetaTitle(new MetaTitle($dto->metaTitle));
        }

        if ($dto->metaDescription !== null) {
            $seoMeta->setMetaDescription(new MetaDescription($dto->metaDescription));
        }

        if ($dto->canonical !== null) {
            $seoMeta->setCanonical(new CanonicalUrl($dto->canonical));
        }

        $seoMeta->setMetaKeywords($dto->metaKeywords);
        $seoMeta->setRobots($dto->robots);
        $seoMeta->setHreflang($dto->hreflang);
        $seoMeta->setOg($dto->og);
        $seoMeta->setTwitter($dto->twitter);
        $seoMeta->setStructuredData($dto->structuredData);
        $seoMeta->setSchemaType($dto->schemaType);
        $seoMeta->setSitemapPriority($dto->sitemapPriority);
        $seoMeta->setSitemapChangefreq($dto->sitemapChangefreq);
        $seoMeta->setIsActive($dto->isActive);

        return $seoMeta;
    }

    public function createSlugHistory(string $seoMetaId, string $oldSlug, string $newSlug): SlugHistory
    {
        return new SlugHistory(
            id: (string) Str::uuid(),
            seoMetaId: $seoMetaId,
            oldSlug: $oldSlug,
            newSlug: $newSlug
        );
    }
}

