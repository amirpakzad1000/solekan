<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Policies;

use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final class SeoPolicy
{
    private function robotsDirectives(SeoMeta $meta): array
    {
        return array_map('trim', explode(',', strtolower($meta->robots())));
    }

    public function shouldIndex(SeoMeta $seoMeta): bool
    {
        if (!$seoMeta->isActive()) {
            return false;
        }

        if (in_array('noindex', $this->robotsDirectives($seoMeta), true) || in_array('none', $this->robotsDirectives($seoMeta), true)) {
            return false;
        }

        return true;
    }

    public function shouldFollow(SeoMeta $seoMeta): bool
    {
        if (in_array('nofollow', $this->robotsDirectives($seoMeta), true) || in_array('none', $this->robotsDirectives($seoMeta), true)) {
            return false;
        }

        return true;
    }

    public function shouldIncludeInSitemap(SeoMeta $seoMeta): bool
    {
        if (!$this->shouldIndex($seoMeta)) {
            return false;
        }

        if (!$seoMeta->isActive()) {
            return false;
        }

        return true;
    }

    public function resolveRobots(SeoMeta $seoMeta): string
    {
        if (!$seoMeta->isActive()) {
            return 'noindex,nofollow';
        }

        return $seoMeta->robots();
    }

    public function shouldUseCanonical(SeoMeta $seoMeta): bool
    {
        return $seoMeta->canonical() !== null || $this->shouldIndex($seoMeta);
    }

    public function determineSitemapPriority(SeoContextType|string $context, float $basePriority): float
    {
        $contextKey = $context instanceof SeoContextType ? $context->value : strtolower(trim($context));

        return match ($contextKey) {
            'landing' => min(1.0, $basePriority + 0.2),
            'page' => min(1.0, $basePriority + 0.1),
            default => $basePriority,
        };
    }

    public function determineSitemapChangefreq(SeoContextType|string $context, string $baseChangefreq): string
    {
        $contextKey = $context instanceof SeoContextType ? $context->value : strtolower(trim($context));

        return match ($contextKey) {
            'landing' => 'weekly',
            'article' => 'monthly',
            'category' => 'weekly',
            default => $baseChangefreq,
        };
    }
}
