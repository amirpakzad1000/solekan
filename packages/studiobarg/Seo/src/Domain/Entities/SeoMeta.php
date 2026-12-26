<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Entities;

use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Domain\ValueObjects\CanonicalUrl;
use Studiobarg\Seo\Domain\ValueObjects\Hreflang;
use Studiobarg\Seo\Domain\ValueObjects\MetaDescription;
use Studiobarg\Seo\Domain\ValueObjects\MetaTitle;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final class SeoMeta
{
    private string $id;
    private string $seoableId;
    private string $seoableType;
    private SeoContextType $context;
    private string $slug;
    private string $locale = 'fa';
    private ?MetaTitle $metaTitle = null;
    private ?MetaDescription $metaDescription = null;
    private array $metaKeywords = [];
    private ?CanonicalUrl $canonical = null;
    private string $robots = 'index,follow';
    private array $hreflang = [];
    private array $og = [];
    private array $twitter = [];
    private array $structuredData = [];
    private ?string $schemaType = null;
    private float $sitemapPriority = 0.5;
    private string $sitemapChangefreq = 'weekly';
    private bool $isActive = true;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        string $id,
        string $seoableId,
        string $seoableType,
        SeoContextType|string $context,
        string $slug,
        string $locale = 'fa'
    ) {
        $this->id = $id;
        $this->seoableId = $seoableId;
        $this->seoableType = $seoableType;
        $this->context = $context instanceof SeoContextType ? $context : SeoContextType::fromString($context);
        $this->slug = $slug;
        $this->locale = $locale;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function seoableId(): string
    {
        return $this->seoableId;
    }

    public function seoableType(): string
    {
        return $this->seoableType;
    }

    public function context(): SeoContextType
    {
        return $this->context;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function updateSlug(string $newSlug): void
    {
        if ($this->slug !== $newSlug) {
            $this->slug = $newSlug;
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function metaTitle(): ?MetaTitle
    {
        return $this->metaTitle;
    }

    public function setMetaTitle(?MetaTitle $metaTitle): void
    {
        $this->metaTitle = $metaTitle;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function metaDescription(): ?MetaDescription
    {
        return $this->metaDescription;
    }

    public function setMetaDescription(?MetaDescription $metaDescription): void
    {
        $this->metaDescription = $metaDescription;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function metaKeywords(): array
    {
        return $this->metaKeywords;
    }

    public function setMetaKeywords(array $metaKeywords): void
    {
        $this->metaKeywords = $metaKeywords;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function canonical(): ?CanonicalUrl
    {
        return $this->canonical;
    }

    public function setCanonical(?CanonicalUrl $canonical): void
    {
        $this->canonical = $canonical;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function robots(): string
    {
        return $this->robots;
    }

    public function setRobots(string $robots): void
    {
        $this->robots = $robots;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function hreflang(): array
    {
        return $this->hreflang;
    }

    public function setHreflang(array $hreflang): void
    {
        $this->hreflang = $hreflang;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function og(): array
    {
        return $this->og;
    }

    public function setOg(array $og): void
    {
        $this->og = $og;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function twitter(): array
    {
        return $this->twitter;
    }

    public function setTwitter(array $twitter): void
    {
        $this->twitter = $twitter;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function structuredData(): array
    {
        return $this->structuredData;
    }

    public function setStructuredData(array $structuredData): void
    {
        $this->structuredData = $structuredData;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function schemaType(): ?string
    {
        return $this->schemaType;
    }

    public function setSchemaType(?string $schemaType): void
    {
        $this->schemaType = $schemaType;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function sitemapPriority(): float
    {
        return $this->sitemapPriority;
    }

    public function setSitemapPriority(float $sitemapPriority): void
    {
        if ($sitemapPriority < 0.0 || $sitemapPriority > 1.0) {
            throw new \InvalidArgumentException('Sitemap priority must be between 0.0 and 1.0');
        }
        $this->sitemapPriority = $sitemapPriority;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function sitemapChangefreq(): string
    {
        return $this->sitemapChangefreq;
    }

    public function setSitemapChangefreq(string $sitemapChangefreq): void
    {
        $validFreqs = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];
        if (!in_array($sitemapChangefreq, $validFreqs, true)) {
            throw new \InvalidArgumentException('Invalid sitemap changefreq value');
        }
        $this->sitemapChangefreq = $sitemapChangefreq;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function isIndexable(): bool
    {
        if (!$this->isActive) {
            return false;
        }

        if (array_intersect(['noindex', 'none'], array_map('trim', explode(',', strtolower($this->robots))))) {
            return false;
        }

        return true;
    }

    public function restoreTimestamps(\DateTimeImmutable $createdAt, \DateTimeImmutable $updatedAt): void
    {
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function applyUpdate(UpdateSeoDto $dto): array
    {
        $changes = [];

        if ($dto->slug !== null && $dto->slug !== $this->slug) {
            $this->updateSlug($dto->slug);
            $changes['slug'] = $dto->slug;
        }

        if ($dto->metaTitle !== null && $this->metaTitle?->value() !== $dto->metaTitle) {
            $this->setMetaTitle(new MetaTitle($dto->metaTitle));
            $changes['meta_title'] = $dto->metaTitle;
        }

        if ($dto->metaDescription !== null && $this->metaDescription?->value() !== $dto->metaDescription) {
            $this->setMetaDescription(new MetaDescription($dto->metaDescription));
            $changes['meta_description'] = $dto->metaDescription;
        }

        if ($dto->canonical !== null && $this->canonical?->value() !== $dto->canonical) {
            $this->setCanonical(new CanonicalUrl($dto->canonical));
            $changes['canonical'] = $dto->canonical;
        }

        if ($dto->metaKeywords !== null && $this->metaKeywords !== $dto->metaKeywords) {
            $this->setMetaKeywords($dto->metaKeywords);
            $changes['meta_keywords'] = $dto->metaKeywords;
        }

        if ($dto->robots !== null && $this->robots !== $dto->robots) {
            $this->setRobots($dto->robots);
            $changes['robots'] = $dto->robots;
        }

        if ($dto->hreflang !== null && $this->hreflang !== $dto->hreflang) {
            $this->setHreflang($dto->hreflang);
            $changes['hreflang'] = $dto->hreflang;
        }

        if ($dto->og !== null && $this->og !== $dto->og) {
            $this->setOg($dto->og);
            $changes['og'] = $dto->og;
        }

        if ($dto->twitter !== null && $this->twitter !== $dto->twitter) {
            $this->setTwitter($dto->twitter);
            $changes['twitter'] = $dto->twitter;
        }

        if ($dto->structuredData !== null && $this->structuredData !== $dto->structuredData) {
            $this->setStructuredData($dto->structuredData);
            $changes['structured_data'] = $dto->structuredData;
        }

        if ($dto->schemaType !== null && $this->schemaType !== $dto->schemaType) {
            $this->setSchemaType($dto->schemaType);
            $changes['schema_type'] = $dto->schemaType;
        }

        if ($dto->sitemapPriority !== null && $this->sitemapPriority !== $dto->sitemapPriority) {
            $this->setSitemapPriority($dto->sitemapPriority);
            $changes['sitemap_priority'] = $dto->sitemapPriority;
        }

        if ($dto->sitemapChangefreq !== null && $this->sitemapChangefreq !== $dto->sitemapChangefreq) {
            $this->setSitemapChangefreq($dto->sitemapChangefreq);
            $changes['sitemap_changefreq'] = $dto->sitemapChangefreq;
        }

        if ($dto->isActive !== null && $this->isActive !== $dto->isActive) {
            $this->setIsActive($dto->isActive);
            $changes['is_active'] = $dto->isActive;
        }

        return $changes;
    }
}

