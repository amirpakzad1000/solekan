<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Services;

use Studiobarg\Seo\Domain\Contracts\SlugGeneratorInterface;
use Studiobarg\Seo\Domain\ValueObjects\MetaDescription;
use Studiobarg\Seo\Domain\ValueObjects\MetaTitle;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final class SeoGeneratorService
{
    public function __construct(
        private readonly SlugGeneratorInterface $slugGenerator
    ) {
    }

    public function generateMetaTitle(
        SeoContextType|string $context,
        array $attributes,
        ?string $locale = null,
    ): MetaTitle {
        $contextKey = $context instanceof SeoContextType ? $context->value : strtolower(trim($context));

        $title = match ($contextKey) {
            'article' => $this->generateArticleTitle($attributes),
            'category' => $this->generateCategoryTitle($attributes),
            'page' => $this->generatePageTitle($attributes),
            'landing' => $this->generateLandingTitle($attributes),
            default => mb_substr((string) ($attributes['title'] ?? $attributes['name'] ?? config('app.name', 'Seo')), 0, 60),
        };

        return new MetaTitle($title);
    }

    public function generateMetaDescription(
        SeoContextType|string $context,
        array $attributes,
        ?string $locale = null,
    ): MetaDescription {
        $contextKey = $context instanceof SeoContextType ? $context->value : strtolower(trim($context));

        $description = match ($contextKey) {
            'article' => $this->generateArticleDescription($attributes),
            'category' => $this->generateCategoryDescription($attributes),
            'page' => $this->generatePageDescription($attributes),
            'landing' => $this->generateLandingDescription($attributes),
            default => $this->generatePageDescription($attributes),
        };

        return new MetaDescription($description);
    }

    public function generateSlug(string $name, SeoContextType|string $context): string
    {
        return $this->slugGenerator->generate($name);
    }

    private function generateArticleTitle(array $attributes): string
    {
        $title = $attributes['title'] ?? 'Blog';
        return mb_substr($title, 0, 60);
    }

    private function generateArticleDescription(array $attributes): string
    {
        $excerpt = (string) ($attributes['excerpt'] ?? $attributes['description'] ?? $attributes['body'] ?? '');
        $excerpt = trim(preg_replace('/\s+/u', ' ', strip_tags($excerpt)) ?? strip_tags($excerpt));

        if ($excerpt !== '') {
            return mb_substr($excerpt, 0, 160);
        }

        $title = trim((string) ($attributes['title'] ?? ''));
        if ($title !== '') {
            return mb_substr("مقاله: {$title}", 0, 160);
        }

        return 'مطالعه مقاله';
    }

    private function generateCategoryTitle(array $attributes): string
    {
        $name = $attributes['name'] ?? 'Category';
        return mb_substr($name, 0, 60);
    }

    private function generateCategoryDescription(array $attributes): string
    {
        $name = $attributes['name'] ?? 'Category';
        $description = $attributes['description'] ?? '';
        if (!empty($description)) {
            return mb_substr(strip_tags($description), 0, 160);
        }
        return mb_substr((string) $name, 0, 160);
    }

    private function generateBrandTitle(array $attributes): string
    {
        $name = $attributes['name'] ?? 'Brand';
        return mb_substr($name, 0, 60);
    }

    private function generateBrandDescription(array $attributes): string
    {
        $name = $attributes['name'] ?? 'Brand';
        $description = $attributes['description'] ?? '';
        if (!empty($description)) {
            return mb_substr(strip_tags($description), 0, 160);
        }
        return mb_substr((string) $name, 0, 160);
    }

    private function generatePageTitle(array $attributes): string
    {
        $title = $attributes['title'] ?? 'Page';
        return mb_substr($title, 0, 60);
    }

    private function generatePageDescription(array $attributes): string
    {
        $description = $attributes['description'] ?? '';
        if (!empty($description)) {
            return mb_substr(strip_tags($description), 0, 160);
        }
        return mb_substr('Visit our page for more information', 0, 160);
    }

    private function generateLandingTitle(array $attributes): string
    {
        $title = $attributes['title'] ?? 'Landing Page';
        return mb_substr($title, 0, 60);
    }

    private function generateLandingDescription(array $attributes): string
    {
        $description = $attributes['description'] ?? '';
        if (!empty($description)) {
            return mb_substr(strip_tags($description), 0, 160);
        }
        return mb_substr((string) ($attributes['title'] ?? ''), 0, 160);
    }

    private function generatePortfolioTitle(array $attributes): string
    {
        $title = $attributes['title'] ?? 'نمونه کار';

        return mb_substr("{$title} | نمونه کار", 0, 60);
    }

    private function generatePortfolioDescription(array $attributes): string
    {
        $description = $attributes['description'] ?? '';

        if (!empty($description)) {
            $result = mb_substr(strip_tags($description), 0, 120);
        } else {
            $result = 'مشاهده جزئیات نمونه کار';
        }

        return mb_substr($result, 0, 160);
    }


    private function generateServiceTitle(array $attributes): string
    {
        $service = $attributes['title'] ?? 'خدمات';

        return mb_substr("{$service}", 0, 60);
    }

    private function generateServiceDescription(array $attributes): string
    {
        $service = $attributes['title'] ?? 'خدمات';

        if ($service) {
            $description = "خدمات و سرویس های {$service}. ";
        } else {
            $description = "خدمات و سرویس های {$service}. ";
        }
        
        return mb_substr($description, 0, 160);
    }
}

