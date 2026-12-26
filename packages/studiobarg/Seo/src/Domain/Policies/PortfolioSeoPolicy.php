<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Policies;

use Studiobarg\Seo\Application\DTOs\PortfolioSeoSignals;

final class PortfolioSeoPolicy
{
    private const MIN_PHOTOS = 0;
    private const MIN_DESCRIPTION_LENGTH = 100;

    public function shouldIndex(PortfolioSeoSignals $signals): bool
    {
        if ($signals->isInactive()) {
            return false;
        }

        if (!$signals->isActive) {
            return false;
        }

        if ($signals->photosCount < self::MIN_PHOTOS) {
            return false;
        }

        if ($signals->descriptionLength < self::MIN_DESCRIPTION_LENGTH) {
            return false;
        }

        if (!$signals->hasPrice) {
            return false;
        }

        return true;
    }

    public function resolveRobots(PortfolioSeoSignals $signals): string
    {
        if (!$this->shouldIndex($signals)) {
            return 'noindex,follow';
        }

        return 'index,follow';
    }

    public function shouldIncludeInSitemap(PortfolioSeoSignals $signals): bool
    {
        return $this->shouldIndex($signals);
    }

    public function resolveCanonical(PortfolioSeoSignals $signals, ?string $currentCanonical, ?string $fallbackUrl = null): ?string
    {
 /*       if (!$this->shouldIndex($signals)) {
            if ($signals->isInactive()) {
                if ($signals->serviceCanonicalUrl !== null) {
                    return $signals->neighborhoodCanonicalUrl;
                }

                if ($signals->cityCanonicalUrl !== null) {
                    return $signals->cityCanonicalUrl;
                }

                return $fallbackUrl;
            }
            
            if ($signals->neighborhoodCanonicalUrl !== null) {
                return $signals->neighborhoodCanonicalUrl;
            }
        }*/

        return $currentCanonical;
    }

    public function determineSitemapPriority(PortfolioSeoSignals $signals, float $basePriority): float
    {
        if (!$this->shouldIndex($signals)) {
            return 0.0;
        }

        $priority = $basePriority;

        if ($signals->photosCount >= 12) {
            $priority += 0.1;
        }

        if ($signals->descriptionLength >= 500) {
            $priority += 0.1;
        }

        return min(1.0, $priority);
    }

}
